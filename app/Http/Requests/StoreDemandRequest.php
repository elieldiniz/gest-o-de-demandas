<?php

namespace App\Http\Requests;

use App\Support\Text;
use Illuminate\Foundation\Http\FormRequest;

class StoreDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Apara textos antes de validar (título só com espaços vira vazio). */
    protected function prepareForValidation(): void
    {
        $trim = fn (string $k) => is_string($this->input($k)) ? trim($this->input($k)) : $this->input($k);

        $this->merge([
            'title' => $trim('title'),
            'assignee' => $trim('assignee'),
            'requester' => $trim('requester'),
            'description' => $trim('description'),
            'due_date' => $trim('due_date') ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'demand_type_id' => ['required', 'integer', 'exists:demand_types,id'],
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
            'priority_id' => ['nullable', 'integer', 'exists:priorities,id'],
            'assignee' => ['required', 'string', 'max:255'],
            'requester' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'Informe um título para a demanda.',
            'assignee.required' => 'Informe o responsável.',
            'demand_type_id.required' => 'Selecione o tipo.',
            'status_id.required' => 'Selecione o status.',
            'due_date.date_format' => 'Informe uma data válida.',
        ];
    }

    /** Atributos persistíveis (responsável resolvido pelo nome). */
    public function demandAttributes(): array
    {
        $data = $this->validated();
        $assignee = \App\Models\Assignee::findOrCreateByName($data['assignee']);
        unset($data['assignee']);

        foreach (['description', 'requester'] as $k) {
            $data[$k] = Text::isBlank($data[$k] ?? null) ? null : $data[$k];
        }

        return $data + ['assignee_id' => $assignee?->id];
    }
}
