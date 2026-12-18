<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** An employee's signature image, kept on the private disk and printed under their name on reports. */
class SignatureService
{
    public const DISK = 'local';

    public function store(User $user, UploadedFile $file): User
    {
        $old = $user->signature_path;
        $path = $file->storeAs('signatures', $user->id.'-'.Str::random(10).'.'.($file->extension() ?: 'png'), self::DISK);
        $user->forceFill(['signature_path' => $path])->save();
        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        return $user;
    }

    public function remove(User $user): User
    {
        if ($user->signature_path) {
            Storage::disk(self::DISK)->delete($user->signature_path);
            $user->forceFill(['signature_path' => null])->save();
        }

        return $user;
    }

    /** The image as a data: URL (so it prints and travels with the approved report), or null. */
    public function dataUrl(User $user): ?string
    {
        $path = $user->signature_path;
        if (! $path || ! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }
        $disk = Storage::disk(self::DISK);

        return 'data:'.($disk->mimeType($path) ?: 'image/png').';base64,'.base64_encode($disk->get($path));
    }
}
