<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records «سجل النشاط». Model changes come through the LogsActivity trait; sign-ins and changes that are not a
 * model's own columns (a role's permissions, a user's roles) are recorded here directly. Several edits of the same
 * record by the same person within MERGE_MINUTES become one line (autosave, an assessment's answers), and an
 * edit right after the record's creation joins the creation line.
 */
class ActivityLogger
{
    public const MERGE_MINUTES = 10;

    /** Never logged on any model. */
    private const IGNORED = ['created_at', 'updated_at', 'deleted_at', 'remember_token', 'last_login_at', 'last_login_ip', 'reminder_sent_at'];

    /** Logged as changed, without the value, on any model. */
    private const HIDDEN = ['password'];

    private const MASK = '•••';

    private static bool $paused = false;

    /** Runs the callback without logging (seeders, imports). */
    public static function quietly(callable $callback): mixed
    {
        $before = self::$paused;
        self::$paused = true;
        try {
            return $callback();
        } finally {
            self::$paused = $before;
        }
    }

    public static function model(string $action, Model $model): void
    {
        if (self::$paused) {
            return;
        }
        $changes = match ($action) {
            'created' => self::values($model, $model->getAttributes(), null),
            'updated' => self::diff($model),
            'deleted' => self::values($model, $model->getRawOriginal(), true),
            default => [],
        };
        if ($action === 'updated' && $changes === []) {
            return;
        }
        if ($action === 'updated' && self::merge($model, $changes)) {
            return;
        }
        self::write($action, $model->activityModule(), $model, $changes ?: null);
    }

    /**
     * A change that is not a column of the subject, e.g. ['permissions' => [old, new]]. It joins the line this
     * person just wrote for the subject (its creation or edit), or becomes an edit line of its own.
     */
    public static function attach(Model $subject, array $changes): void
    {
        $changes = array_filter($changes, fn ($pair) => $pair[0] != $pair[1]);
        if ($changes === [] || self::$paused) {
            return;
        }
        $last = self::subjectId($subject) === null ? null : ActivityLog::query()
            ->where('user_id', Auth::id())
            ->whereIn('action', ['created', 'updated'])
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', self::subjectId($subject))
            ->where('created_at', '>=', now()->subMinutes(self::MERGE_MINUTES))
            ->latest('id')
            ->first();
        if ($last && $last->id === ActivityLog::query()->where('subject_type', $subject->getMorphClass())->where('subject_id', self::subjectId($subject))->max('id')) {
            $merged = $last->changes ?? [];
            foreach ($changes as $field => [$old, $new]) {
                $merged[$field] = [$last->action === 'created' ? null : (array_key_exists($field, $merged) ? $merged[$field][0] : $old), $new];
            }
            $last->update(['changes' => $merged]);

            return;
        }
        self::write('updated', $subject->activityModule(), $subject, $changes);
    }

    public static function auth(string $action, ?User $user, ?string $label = null): void
    {
        if (self::$paused) {
            return;
        }
        // A failed sign-in is not the account's own act: whoever typed the password is unknown.
        self::write($action, 'auth', $user, null, $action === 'login_failed' ? null : $user, $label);
    }

    // ───────── internals ─────────

    private static function write(string $action, string $module, ?Model $subject, ?array $changes, ?User $actor = null, ?string $label = null): void
    {
        $actor ??= Auth::user();
        // A parent signing up creates their own account.
        if (! $actor && $action === 'created' && $subject instanceof User && $module === 'guardians') {
            $actor = $subject;
        }
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
        ActivityLog::create([
            'user_id' => $actor?->id,
            'user_name' => $actor?->name,
            'user_type' => $actor?->type?->value,
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject ? self::subjectId($subject) : null,
            'subject_label' => $label ?? ($subject && method_exists($subject, 'activityLabel') ? mb_substr($subject->activityLabel(), 0, 250) : null),
            'changes' => $changes,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 250) : null,
        ]);
    }

    /**
     * The record's id for the integer subject_id column. A record keyed by text (a Setting's
     * "booking.consultation_fee") has none: MySQL refuses the text, and the label names it instead.
     */
    private static function subjectId(Model $model): ?int
    {
        $key = $model->getKey();

        return is_int($key) || (is_string($key) && ctype_digit($key)) ? (int) $key : null;
    }

    /** Joins this edit to the same person's last edit of the record, if it was a moment ago. */
    private static function merge(Model $model, array $changes): bool
    {
        $actor = Auth::user();
        if (self::subjectId($model) === null) {
            return false;
        }
        $last = ActivityLog::query()
            ->where('user_id', $actor?->id)
            ->whereIn('action', ['created', 'updated'])
            ->where('subject_type', $model->getMorphClass())
            ->where('subject_id', self::subjectId($model))
            ->where('created_at', '>=', now()->subMinutes(self::MERGE_MINUTES))
            ->latest('id')
            ->first();
        if (! $last || $last->id !== ActivityLog::query()->where('subject_type', $model->getMorphClass())->where('subject_id', self::subjectId($model))->max('id')) {
            return false;
        }
        $merged = $last->changes ?? [];
        $created = $last->action === 'created';
        foreach ($changes as $field => [$old, $new]) {
            // A record edited right after its creation: the creation line takes the new values.
            $merged[$field] = [$created ? null : (array_key_exists($field, $merged) ? $merged[$field][0] : $old), $new];
            if (! $created && $merged[$field][0] === $merged[$field][1] && $new !== self::MASK) {
                unset($merged[$field]);
            }
        }
        $merged === [] && ! $created ? $last->delete() : $last->update(['changes' => $merged, 'subject_label' => mb_substr($model->activityLabel(), 0, 250)]);

        return true;
    }

    private static function diff(Model $model): array
    {
        $changes = [];
        foreach ($model->getChanges() as $field => $new) {
            if (self::ignored($model, $field)) {
                continue;
            }
            $old = self::plain($model->getRawOriginal($field));
            $new = self::plain($new);
            if ($old === $new) {
                continue;
            }
            $changes[$field] = self::hidden($model, $field) ? [self::MASK, self::MASK] : [$old, $new];
        }

        return $changes;
    }

    /** Every field of a new or deleted record: [null, value] when created, [value, null] when deleted. */
    private static function values(Model $model, array $attributes, ?bool $old): array
    {
        $out = [];
        foreach ($attributes as $field => $value) {
            if ($field === $model->getKeyName() || self::ignored($model, $field) || $value === null || $value === '') {
                continue;
            }
            $value = self::hidden($model, $field) ? self::MASK : self::plain($value);
            $out[$field] = $old ? [$value, null] : [null, $value];
        }

        return $out;
    }

    private static function ignored(Model $model, string $field): bool
    {
        return in_array($field, self::IGNORED, true) || in_array($field, $model->activityIgnored(), true);
    }

    private static function hidden(Model $model, string $field): bool
    {
        return in_array($field, self::HIDDEN, true) || in_array($field, $model->activityHidden(), true);
    }

    /** Raw column value as plain JSON data (json columns decoded, dates as text). */
    private static function plain(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['{', '['], true)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        return $value;
    }
}
