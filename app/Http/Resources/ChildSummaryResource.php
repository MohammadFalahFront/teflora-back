<?php

namespace App\Http\Resources;

use App\Models\Child;
use Illuminate\Http\Request;

/** @mixin Child */
class ChildSummaryResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'file_no' => $this->file_no,
            ...$this->translated('first_name'),
            ...$this->translated('last_name'),
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'status' => $this->status,
            ...$this->timestamps(),
        ];
    }
}
