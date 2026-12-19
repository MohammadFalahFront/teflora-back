<?php

namespace App\Http\Resources;

use App\Models\Child;
use App\Models\SupportMessage;
use Illuminate\Http\Request;

/** @mixin SupportMessage */
class SupportMessageResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $staff = $request->user()?->type?->value !== 'parent';

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'source' => $this->source ?? 'portal',
            // A website visitor: no account, so the dashboard reaches them by WhatsApp or email, not a reply here.
            'guest' => $this->when($staff && $this->fromWebsite(), fn () => [
                'name' => $this->guest_name,
                'phone' => $this->guest_phone,
                'email' => $this->guest_email,
            ]),
            'can_reply' => $this->when($staff, fn () => ! $this->fromWebsite()),
            'subject' => $this->subject,
            'body' => $this->body,
            'status' => $this->status?->value,
            'child' => $this->whenLoaded('child', fn () => $this->child ? ['id' => $this->child->id, 'full_name' => $this->child->fullName()] : null),
            'reply' => $this->reply,
            'replied_at' => $this->replied_at?->toIso8601String(),
            // Who sent it, with what the dashboard needs to reach them; the parent gets only the staff names.
            'parent' => $this->when($staff, fn () => $this->whenLoaded('parent', fn () => $this->parent ? [
                'id' => $this->parent->id,
                'name' => $this->parent->name,
                'email' => $this->parent->email,
                'phone' => $this->parent->phone,
                'status' => $this->parent->status?->value,
                'deleted' => $this->parent->trashed(),
                'children_count' => $this->parent->children_count,
                'children' => $this->parent->relationLoaded('children') ? $this->parent->children->map(fn (Child $c) => [
                    'id' => $c->id,
                    'file_no' => $c->file_no,
                    'full_name' => $c->fullName(),
                    'gender' => $c->gender?->value,
                    'age_months' => $c->date_of_birth ? (int) $c->date_of_birth->diffInMonths(now()) : null,
                ])->values() : null,
                'created_at' => $this->parent->created_at?->toIso8601String(),
            ] : null)),
            'read_at' => $this->when($staff, fn () => $this->read_at?->toIso8601String()),
            'read_by' => $this->when($staff, fn () => $this->whenLoaded('reader', fn () => $this->reader ? ['id' => $this->reader->id, 'name' => $this->reader->name] : null)),
            'replied_by' => $this->whenLoaded('replier', fn () => $this->replier ? ['id' => $this->replier->id, 'name' => $this->replier->name] : null),
            ...$this->timestamps(),
        ];
    }
}
