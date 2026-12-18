<?php

namespace App\Models\Concerns;

use App\Support\ActivityLogger;

/**
 * Writes every create, update, delete and restore of the model to «سجل النشاط».
 * A model may set:
 *   protected string $activityModule = 'children';   the module it belongs to (permission prefix)
 *   protected array $activityHidden = ['password'];   fields logged as changed, without their values
 *   protected array $activityIgnored = ['x'];         fields never logged
 * and override activityLabel() for the name shown in the log.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => ActivityLogger::model('created', $model));
        static::updated(fn ($model) => ActivityLogger::model('updated', $model));
        static::deleted(fn ($model) => ActivityLogger::model('deleted', $model));
        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($model) => ActivityLogger::model('restored', $model));
        }
    }

    public function activityModule(): string
    {
        return property_exists($this, 'activityModule') ? $this->activityModule : $this->getTable();
    }

    public function activityHidden(): array
    {
        return property_exists($this, 'activityHidden') ? $this->activityHidden : [];
    }

    public function activityIgnored(): array
    {
        return property_exists($this, 'activityIgnored') ? $this->activityIgnored : [];
    }

    public function activityLabel(): string
    {
        foreach (['reference', 'name', 'title', 'key'] as $field) {
            $value = $this->getAttribute($field);
            if (filled($value) && is_scalar($value)) {
                return (string) $value;
            }
        }

        return '#'.$this->getKey();
    }
}
