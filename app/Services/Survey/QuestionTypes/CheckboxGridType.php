<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;
use Illuminate\Validation\Rule;

class CheckboxGridType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_CHECKBOX_GRID;
    }

    public function isEmpty($value): bool
    {
        if (!is_array($value)) {
            return true;
        }

        foreach ($value as $columns) {
            if (is_array($columns) && count($columns) > 0) {
                return false;
            }
        }

        return true;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        if (!is_array($value)) {
            return 'Responda a grade.';
        }

        $rows = $question->optionLabels('row');
        $columns = $question->optionLabels('column');
        foreach ($value as $row => $picked) {
            if (!in_array((string) $row, $rows, true) || !is_array($picked)) {
                return 'Linha inválida na grade.';
            }
            foreach ($picked as $column) {
                if (!in_array(trim((string) $column), $columns, true)) {
                    return 'Selecione apenas colunas disponíveis.';
                }
            }
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        $clean = [];
        $parts = [];
        foreach ($value as $row => $picked) {
            $labels = array_values(array_map(fn ($column) => trim((string) $column), $picked));
            $clean[(string) $row] = $labels;
            $parts[] = $row . ': ' . implode(', ', $labels);
        }

        return $this->stored(implode('; ', $parts), $clean);
    }

    public function rules(SurveyQuestion $question): array
    {
        return ['array'];
    }

    public function extraRules(SurveyQuestion $question): array
    {
        $columns = $question->optionLabels('column');
        $item = ['string'];
        if ($columns) {
            $item[] = Rule::in($columns);
        }

        return [
            'answers.' . $question->id . '.*' => ['array'],
            'answers.' . $question->id . '.*.*' => $item,
        ];
    }

    public function aggregates(): bool
    {
        return true;
    }

    public function summary(SurveyQuestion $question, iterable $rows): array
    {
        $counts = [];
        foreach ($question->optionLabels('row') as $row) {
            foreach ($question->optionLabels('column') as $column) {
                $counts[$row . ' / ' . $column] = 0;
            }
        }

        foreach ($rows as $answer) {
            $json = is_array($answer->value_json ?? null) ? $answer->value_json : [];
            foreach ($json as $row => $picked) {
                foreach ((array) $picked as $column) {
                    $key = $row . ' / ' . $column;
                    if (!array_key_exists($key, $counts)) {
                        $counts[$key] = 0;
                    }
                    $counts[$key]++;
                }
            }
        }

        return ['counts' => $counts, 'average' => null];
    }
}
