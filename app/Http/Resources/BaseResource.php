<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Base for every API resource.
 *
 * Translatable fields are returned twice:
 *   "name"              => value in the request language (for display)
 *   "name_translations" => {"ar": "...", "en": "..."}  (for edit forms in the dashboard)
 */
abstract class BaseResource extends JsonResource
{
    protected function translated(string $attribute): array
    {
        return [
            $attribute => $this->resource->getTranslation($attribute, app()->getLocale()),
            $attribute.'_translations' => (object) $this->resource->getTranslations($attribute),
        ];
    }

    protected function timestamps(): array
    {
        return [
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
