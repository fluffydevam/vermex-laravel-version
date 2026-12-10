<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveJobAreaFindingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->job_order);
    }

    public function rules(): array
    {
        return [
            'findings' => 'nullable|array|max:50',
            'findings.*.area' => 'nullable|string|max:255',
            'findings.*.action_taken' => 'nullable|string|max:255',
        ];
    }
}
