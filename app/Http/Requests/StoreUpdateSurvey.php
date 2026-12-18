<?php

namespace App\Http\Requests;

use App\Models\Survey;
use App\Models\SurveyQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUpdateSurvey extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $questions = $this->input('questions', []);
        if (!is_array($questions)) {
            return;
        }

        foreach ($questions as $i => $question) {
            if (!is_array($question)) {
                continue;
            }
            foreach (['required', 'allow_justification', 'allow_other'] as $flag) {
                if (array_key_exists($flag, $question)) {
                    $questions[$i][$flag] = filter_var($question[$flag], FILTER_VALIDATE_BOOLEAN);
                }
            }
            foreach (['options', 'grid_rows', 'grid_columns'] as $field) {
                if (!isset($question[$field]) || !is_string($question[$field])) {
                    continue;
                }
                $lines = preg_split('/\r\n|\r|\n/', $question[$field]) ?: [];
                $questions[$i][$field] = array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
            }
        }

        $merge = ['questions' => $questions];
        foreach (['opens_at', 'closes_at', 'confirmation_message', 'description'] as $field) {
            if ($this->input($field) === '') {
                $merge[$field] = null;
            }
        }
        if ($this->filled('status')) {
            $merge['is_active'] = $this->input('status') === Survey::STATUS_PUBLISHED;
        } else {
            $merge['is_active'] = $this->boolean('is_active');
        }
        foreach (['collect_email', 'limit_one_response', 'shuffle_questions'] as $flag) {
            if ($this->exists($flag)) {
                $merge[$flag] = $this->boolean($flag);
            }
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(Survey::STATUSES)],
            'confirmation_message' => ['nullable', 'string', 'max:2000'],
            'collect_email' => ['sometimes', 'boolean'],
            'limit_one_response' => ['sometimes', 'boolean'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.section_id' => ['nullable', 'integer'],
            'questions.*.section_title' => ['nullable', 'string', 'max:255'],
            'questions.*.type' => ['required', Rule::in(SurveyQuestion::TYPES)],
            'questions.*.prompt' => ['required', 'string', 'min:2', 'max:500'],
            'questions.*.description' => ['nullable', 'string', 'max:2000'],
            'questions.*.image' => ['nullable', 'image', 'max:2048'],
            'questions.*.required' => ['sometimes', 'boolean'],
            'questions.*.allow_justification' => ['sometimes', 'boolean'],
            'questions.*.allow_other' => ['sometimes', 'boolean'],
            'questions.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['nullable', 'string', 'max:255'],
            'questions.*.grid_rows' => ['nullable', 'array'],
            'questions.*.grid_rows.*' => ['nullable', 'string', 'max:255'],
            'questions.*.grid_columns' => ['nullable', 'array'],
            'questions.*.grid_columns.*' => ['nullable', 'string', 'max:255'],
            'questions.*.scale_min' => ['nullable', 'integer', 'between:0,10'],
            'questions.*.scale_max' => ['nullable', 'integer', 'between:1,10'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ($this->input('questions', []) as $index => $question) {
                $type = $question['type'] ?? null;
                if (in_array($type, SurveyQuestion::CHOICE_TYPES, true)) {
                    $options = $question['options'] ?? [];
                    if (!is_array($options) || count(array_filter($options, fn ($option) => $option !== '')) < 2) {
                        $validator->errors()->add(
                            "questions.{$index}.options",
                            'Perguntas de escolha precisam de pelo menos 2 opções.'
                        );
                    }
                }
                if (in_array($type, SurveyQuestion::GRID_TYPES, true)) {
                    if (count($question['grid_rows'] ?? []) < 1 || count($question['grid_columns'] ?? []) < 1) {
                        $validator->errors()->add(
                            "questions.{$index}.grid_rows",
                            'A grade precisa de ao menos uma linha e uma coluna.'
                        );
                    }
                }
                if ($type === SurveyQuestion::TYPE_SCALE) {
                    $min = (int) ($question['scale_min'] ?? 1);
                    $max = (int) ($question['scale_max'] ?? 5);
                    if ($min >= $max) {
                        $validator->errors()->add(
                            "questions.{$index}.scale_max",
                            'O fim da escala tem de ser maior que o início.'
                        );
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'title.required' => 'O título da pesquisa é obrigatório.',
            'questions.required' => 'Inclua ao menos uma pergunta.',
            'questions.min' => 'Inclua ao menos uma pergunta.',
            'questions.*.prompt.required' => 'Informe o enunciado da pergunta.',
            'questions.*.type.in' => 'Tipo de pergunta inválido.',
        ];
    }
}
