<?php

namespace App\Http\Requests\Admin\Milestone;

use App\Models\MilestoneItem;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create and update of a milestone. The title is required for a boy and a girl;
 * the other texts may stay empty until the team writes them. On update send only what changes.
 */
class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the route's permission middleware already decided
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $creating ? 'required' : 'sometimes';

        $rules = [
            'level_id' => [$required, 'integer', 'exists:milestone_levels,id'],
            'domain_id' => [$required, 'integer', 'exists:milestone_domains,id'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'wording' => [$required, 'array:'.implode(',', MilestoneItem::GENDERS)],
        ];

        foreach (MilestoneItem::GENDERS as $gender) {
            $rules["wording.{$gender}"] = [$creating ? 'required' : 'sometimes', 'array:'.implode(',', MilestoneItem::WORDING_FIELDS)];
            foreach (MilestoneItem::WORDING_FIELDS as $field) {
                $rules["wording.{$gender}.{$field}"] = $field === 'title'
                    ? [$creating ? 'required' : 'required_with:wording.'.$gender, 'string', 'max:500']
                    : ['nullable', 'string', 'max:2000'];
            }
        }

        return $rules;
    }
}
