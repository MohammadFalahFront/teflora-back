<?php

namespace App\Http\Resources;

use App\Models\ChildAttachment;
use Illuminate\Http\Request;

/** @mixin ChildAttachment — the file itself comes from the download endpoint, never a public URL. */
class ChildAttachmentResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'uploaded_by' => $this->whenLoaded('uploader', fn () => $this->uploader ? ['id' => $this->uploader->id, 'name' => $this->uploader->name] : null),
            ...$this->timestamps(),
        ];
    }
}
