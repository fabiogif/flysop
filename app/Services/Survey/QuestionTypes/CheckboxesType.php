<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;
use Illuminate\Validation\Rule;

class CheckboxesType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_CHECKBOXES;
    }

    public function isEmpty($value): bool
    {
        return !is_array($value) || count(array_filter($value, fn ($item) => trim((string) $item) !== '')) === 0;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        if (!is_array($value)) {
            return 'Selecione ao menos uma opção.';
        }

        $labels = $question->optionLabels();
        $picked = [];
        foreach ($value as $item) {
            $label = trim((string) $item);
            if (!in_array($label, $labels, true)) {
                return 'Selecione apenas opções disponíveis.';
            }
            $picked[] = $label;
        }

        if (array_intersect($picked, $question->otherLabels()) && trim((string) $other) === '') {
            return 'Descreva a opção Outro.';
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        $picked = array_values(array_map(fn ($item) => trim((string) $item), $value));
        $json = $picked;
        $readable = $picked;
        if (array_intersect($picked, $question->otherLabels())) {
            $text = trim((string) $other);
            $json = ['choices' => $picked, 'other' => $text];
            $readable = array_map(function ($label) use ($question, $text) {
                return in_array($label, $question->otherLabels(), true) ? $label . ': ' . $text : $label;
            }, $picked);
        }

        return $this->stored(implode(', ', $readable), $json);
    }

    public function rules(SurveyQuestion $question): array
    {
        return ['array'];
    }

    public function extraRules(SurveyQuestion $question): array
    {
        $labels = $question->optionLabels();
        $item = ['string'];
        if ($labels) {
            $item[] = Rule::in($labels);
        }

        return [
            'answers.' . $question->id . '.*' => $item,
        ];
    }

    public function aggregates(): bool
    {
        return true;
    }

    public function summary(SurveyQuestion $question, iterable $rows): array
    {
        $counts = array_fill_keys($question->optionLabels(), 0);
        foreach ($rows as $row) {
            foreach ($this->choicesOf($row) as $choice) {
                if (!array_key_exists($choice, $counts)) {
                    $counts[$choice] = 0;
                }
                $counts[$choice]++;
            }
        }

        return ['counts' => $counts, 'average' => null];
    }

    /**
     * @return array<int, string>
     */
    private function choicesOf(object $row): array
    {
        $json = $row->value_json ?? null;
        if (is_array($json) && isset($json['choices']) && is_array($json['choices'])) {
            return array_map('strval', $json['choices']);
        }
        if (is_array($json) && array_keys($json) === range(0, count($json) - 1)) {
            return array_map('strval', $json);
        }

        $value = (string) ($row->value ?? '');

        return $value === '' ? [] : array_map('trim', explode(',', $value));
    }
}
