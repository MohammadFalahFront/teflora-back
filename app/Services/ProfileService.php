<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * «ملفي الشخصي»: the signed-in employee's own account. They may change their name, email, phone, language and
 * password; their roles, specialization and consultant / specialist flags stay with whoever manages users.
 */
class ProfileService
{
    public const EDITABLE = ['name', 'email', 'phone', 'locale'];

    public function show(User $user): User
    {
        return $user->load(['roles', 'specialization']);
    }

    public function update(User $user, array $data): User
    {
        $user->update(array_intersect_key($data, array_flip(self::EDITABLE)));

        return $this->show($user);
    }

    /** A new password ends every other session of the account; the one in use stays signed in. */
    public function changePassword(User $user, string $current, string $new): void
    {
        if (! Hash::check($current, $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('profile.wrong_password')]);
        }

        DB::transaction(function () use ($user, $new) {
            $user->update(['password' => $new]);
            $keep = $user->currentAccessToken()?->id;
            $user->tokens()->when($keep, fn ($q) => $q->whereKeyNot($keep))->delete();
        });
    }
}
