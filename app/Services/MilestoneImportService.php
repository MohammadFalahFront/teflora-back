<?php

namespace App\Services;

use App\Models\MilestoneDomain;
use App\Models\MilestoneItem;
use App\Models\MilestoneLevel;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Loads Sawa's Milestone content, exported as JSON with the raw rows of its four tables:
 * {"levels": milestone_levels, "domains": mileston_question_types,
 *  "subtests": milestone_subtests, "questions": milestone_questions}.
 * Running it again updates what it loaded before (matched by Sawa's ids and domain symbols).
 * Domains with a special form (Sawa's EESA) are skipped: they are not scored like milestones.
 */
class MilestoneImportService
{
    /** @return array{levels: int, domains: int, items_created: int, items_updated: int, skipped: int} */
    public function import(array $data): array
    {
        foreach (['levels', 'domains', 'subtests', 'questions'] as $key) {
            if (! isset($data[$key]) || ! is_array($data[$key])) {
                throw new InvalidArgumentException("The file has no \"{$key}\" list.");
            }
        }

        return DB::transaction(function () use ($data) {
            $report = ['levels' => 0, 'domains' => 0, 'items_created' => 0, 'items_updated' => 0, 'skipped' => 0];

            // Sawa level ids → our levels 1..3, in Sawa's order.
            $levelMap = [];
            $sawaLevels = collect($data['levels'])->map(fn ($r) => (array) $r)->sortBy('id')->values();
            foreach ($sawaLevels->take(3) as $index => $row) {
                $level = MilestoneLevel::where('number', $index + 1)->firstOrFail();
                if (filled($row['title'] ?? null)) {
                    $level->update(['name' => trim($row['title'])]);
                }
                $levelMap[$row['id']] = $level->id;
                $report['levels']++;
            }

            // Sawa domain ids → our domains, matched by symbol.
            $domainMap = [];
            $special = [];
            foreach (collect($data['domains'])->map(fn ($r) => (array) $r)->sortBy('id')->values() as $order => $row) {
                if (filled($row['form'] ?? null)) {
                    $special[$row['id']] = true;

                    continue;
                }
                $symbol = trim((string) ($row['sympol'] ?? $row['symbol'] ?? ''));
                if ($symbol === '') {
                    continue;
                }
                $domain = MilestoneDomain::updateOrCreate(['symbol' => $symbol], [
                    'name' => trim((string) ($row['title'] ?? $symbol)),
                    'chart_title' => filled($row['chart_title'] ?? null) ? trim($row['chart_title']) : null,
                    'display_order' => $order + 1,
                ]);
                $domainMap[$row['id']] = $domain->id;
                $report['domains']++;
            }

            $subtestLevel = collect($data['subtests'])->map(fn ($r) => (array) $r)->pluck('level_id', 'id');

            foreach ($data['questions'] as $row) {
                $row = (array) $row;
                $levelId = $levelMap[$subtestLevel[$row['subtest_id'] ?? 0] ?? 0] ?? null;
                $domainId = $domainMap[$row['question_type_id'] ?? 0] ?? null;
                if (! $levelId || ! $domainId || isset($special[$row['question_type_id'] ?? 0])) {
                    $report['skipped']++;

                    continue;
                }

                $item = MilestoneItem::firstOrNew(['source_id' => $row['id']]);
                $report[$item->exists ? 'items_updated' : 'items_created']++;
                $item->fill([
                    'level_id' => $levelId,
                    'domain_id' => $domainId,
                    'display_order' => (int) ($row['display_order'] ?? 0),
                    'wording' => $this->wording($row),
                ])->save();
            }

            return $report;
        });
    }

    /** Sawa's wording (JSON, by gender), or its older single-gender columns when there is none. */
    private function wording(array $row): array
    {
        $wording = $row['wording'] ?? null;
        if (is_string($wording)) {
            $wording = json_decode($wording, true);
        }

        if (! is_array($wording) || ! isset($wording['male'])) {
            $one = [
                'title' => $row['title'] ?? '',
                'strength' => $row['strength_title'] ?? '',
                'half_strength' => $row['strength_title'] ?? '',
                'half_weakness' => $row['weakness_title'] ?? '',
                'zero_weakness' => $row['weakness_0_title'] ?? $row['weakness_title'] ?? '',
                'practice' => '',
            ];
            $wording = ['male' => $one, 'female' => $one];
        }

        foreach (MilestoneItem::GENDERS as $gender) {
            $texts = (array) ($wording[$gender] ?? $wording['male']);
            // Sawa keeps no text for a full score: the skill's own title says it.
            $texts['strength'] = filled($texts['strength'] ?? null) ? $texts['strength'] : ($texts['title'] ?? $row['title'] ?? '');
            $texts['title'] = filled($texts['title'] ?? null) ? $texts['title'] : ($row['title'] ?? '');
            $wording[$gender] = Arr::only($texts, MilestoneItem::WORDING_FIELDS);
        }

        return MilestoneItem::normalizeWording($wording);
    }
}
