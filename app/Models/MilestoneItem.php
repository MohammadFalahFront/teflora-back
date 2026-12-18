<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One milestone. `wording` holds, for "male" and "female", the texts listed in WORDING_FIELDS;
 * {{name}} in them is replaced by the child's name when shown.
 */
class MilestoneItem extends Model
{
    use LogsActivity;

    protected string $activityModule = 'milestone_bank';

    public function activityLabel(): string
    {
        return '#'.$this->display_order;
    }

    /** title = the skill; strength = scored 1; half_* = scored ½; zero_weakness = scored 0; practice = for home. */
    public const WORDING_FIELDS = ['title', 'strength', 'half_strength', 'half_weakness', 'zero_weakness', 'practice'];

    public const GENDERS = ['male', 'female'];

    protected $fillable = ['level_id', 'domain_id', 'display_order', 'wording', 'source_id'];

    protected function casts(): array
    {
        return ['wording' => 'array'];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(MilestoneLevel::class, 'level_id');
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(MilestoneDomain::class, 'domain_id');
    }

    /** Every field for both genders, missing ones as "". */
    public static function normalizeWording(?array $wording): array
    {
        $out = [];
        foreach (self::GENDERS as $gender) {
            foreach (self::WORDING_FIELDS as $field) {
                $out[$gender][$field] = trim((string) ($wording[$gender][$field] ?? ''));
            }
        }

        return $out;
    }
}
