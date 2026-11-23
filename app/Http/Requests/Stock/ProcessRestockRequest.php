<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class ProcessRestockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'owner';
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,reject'],
            'supplier_id' => ['required_if:decision,approve', 'nullable', 'integer', 'exists:suppliers,id'],
            'approved_qty' => ['required_if:decision,approve', 'nullable', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['required_if:decision,approve', 'nullable', 'integer', 'min:1'],
            'owner_notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
