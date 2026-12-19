<?php

namespace App\Services;

use App\Enums\SupportMessageStatus;
use App\Enums\UserType;
use App\Models\Child;
use App\Models\SupportMessage;
use App\Models\User;
use App\Notifications\SupportMessageReplied;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Support\StaffNotifier;

/**
 * «رسائل الدعم». A parent writes from the portal (/parenthome/contact); staff read them in the dashboard, where
 * opening one marks it read, and reply there: the parent sees the reply in the portal and gets it by email.
 * A visitor writes from the website's «تواصل معنا» (/contact): no account, so there is no reply here; staff reach
 * them by WhatsApp or email.
 * List filters: search (reference, subject, body, the sender's name, email or phone), status, source
 * (portal | website), user_id (the parent), date_from / date_to (the centre's local days).
 *
 * @extends BaseService<SupportMessage>
 */
class SupportMessageService extends BaseService
{
    protected string $model = SupportMessage::class;

    protected array $with = ['parent:id,name,email,phone,status,created_at,deleted_at', 'child:id,guardian_id,first_name', 'child.guardian:id,name'];

    protected array $filterable = ['status', 'user_id', 'source'];

    protected int $defaultPerPage = 20;

    // ---- Parent portal -----------------------------------------------------------------

    public function send(User $parent, array $data): SupportMessage
    {
        if (! empty($data['child_id']) && ! Child::where('id', $data['child_id'])->where('guardian_id', $parent->id)->exists()) {
            throw ValidationException::withMessages(['child_id' => __('validation.exists', ['attribute' => 'child_id'])]);
        }

        $message = DB::transaction(function () use ($parent, $data) {
            $message = SupportMessage::create([
                'user_id' => $parent->id,
                'child_id' => $data['child_id'] ?? null,
                'subject' => $data['subject'],
                'body' => $data['body'],
                'status' => SupportMessageStatus::New,
            ]);
            $message->update(['reference' => sprintf('S-%05d', $message->id)]);

            return $message->load($this->with);
        });
        StaffNotifier::supportMessage($message);

        return $message;
    }

    // ---- Website «تواصل معنا» -----------------------------------------------------------

    /** @param array{name: string, phone: string, email?: ?string, message: string} $data */
    public function sendFromWebsite(array $data, ?string $ip): SupportMessage
    {
        $message = DB::transaction(function () use ($data, $ip) {
            $message = SupportMessage::create([
                'source' => SupportMessage::SOURCE_WEBSITE,
                'guest_name' => trim($data['name']),
                'guest_phone' => trim($data['phone']),
                'guest_email' => $data['email'] ?? null,
                'ip' => $ip,
                'subject' => __('messages.support_messages.website_subject'),
                'body' => trim($data['message']),
                'status' => SupportMessageStatus::New,
            ]);
            $message->update(['reference' => sprintf('S-%05d', $message->id)]);

            return $message;
        });
        StaffNotifier::supportMessage($message);

        return $message;
    }

    public function forParent(User $parent): Collection
    {
        return SupportMessage::query()->with($this->with)->where('user_id', $parent->id)->latest('id')->get();
    }

    // ---- Dashboard -------------------------------------------------------------------

    /** Opening a new message marks it read by whoever opened it. */
    public function open(SupportMessage $message, User $staff): SupportMessage
    {
        if ($message->status === SupportMessageStatus::New) {
            $message->update(['status' => SupportMessageStatus::Read, 'read_at' => now(), 'read_by' => $staff->id]);
        }

        return $this->details($message);
    }

    /** A reply can be corrected later: the parent is told again. */
    public function reply(SupportMessage $message, string $reply, User $staff): SupportMessage
    {
        // A website visitor has no account to read a reply: staff reach them by WhatsApp or email.
        if ($message->fromWebsite()) {
            throw ValidationException::withMessages(['reply' => __('messages.support_messages.no_reply_for_website')]);
        }
        $message->update([
            'status' => SupportMessageStatus::Replied,
            'reply' => $reply,
            'replied_at' => now(),
            'replied_by' => $staff->id,
            'read_at' => $message->read_at ?? now(),
            'read_by' => $message->read_by ?? $staff->id,
        ]);
        $message->parent?->notify(new SupportMessageReplied($message));

        return $this->details($message);
    }

    public function details(SupportMessage $message): SupportMessage
    {
        $message->load([
            ...$this->with,
            'parent.children:id,guardian_id,first_name,date_of_birth,gender,file_no',
            'reader:id,name', 'replier:id,name',
        ]);
        if ($message->parent) {
            $message->parent->loadCount('children');
            $message->parent->children->each->setRelation('guardian', $message->parent);
        }

        return $message;
    }

    /** Parents who wrote at least once, for the «ولي الأمر» filter. */
    public function parents(): array
    {
        return User::withTrashed()->where('type', UserType::Parent->value)
            ->whereIn('id', SupportMessage::query()->distinct()->pluck('user_id'))
            ->orderBy('name')->get(['id', 'name', 'email', 'phone'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone])->all();
    }

    /** @return array{new: int, read: int, replied: int} */
    public function counts(): array
    {
        $counts = SupportMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return array_map(fn ($status) => (int) ($counts[$status] ?? 0), array_combine(SupportMessageStatus::values(), SupportMessageStatus::values()));
    }

    protected function applyCustomFilters(Builder $query, array $params): void
    {
        $term = trim((string) ($params['search'] ?? ''));
        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $query->where(fn (Builder $q) => $q->where('reference', 'like', $like)->orWhere('subject', 'like', $like)
                ->orWhere('body', 'like', $like)
                ->orWhere('guest_name', 'like', $like)->orWhere('guest_phone', 'like', $like)->orWhere('guest_email', 'like', $like)
                ->orWhereHas('parent', fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)));
        }
        $tz = (string) config('booking.timezone');
        if (! empty($params['date_from'])) {
            $query->where('created_at', '>=', CarbonImmutable::parse($params['date_from'], $tz)->startOfDay()->utc());
        }
        if (! empty($params['date_to'])) {
            $query->where('created_at', '<=', CarbonImmutable::parse($params['date_to'], $tz)->endOfDay()->utc());
        }
    }
}
