<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class SingleChoiceType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_SINGLE_CHOICE;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        $label = trim((string) $value);
        $labels = $question->optionLabels();
        if (!in_array($label, $labels, true)) {
            return 'Selecione uma das opções disponíveis.';
        }

        if (in_array($label, $question->otherLabels(), true) && trim((string) $other) === '') {
            return 'Descreva a opção Outro.';
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        $label = trim((string) $value);
        if (in_array($label, $question->otherLabels(), true)) {
            $text = trim((string) $other);

            return $this->stored($label . ': ' . $text, ['choice' => $label, 'other' => $text]);
        }

        return $this->stored($label);
    }

    public function rules(SurveyQuestion $question): array
    {
        $rules = ['string'];
        $labels = $question->optionLabels();
        if ($labels) {
            $rules[] = \Illuminate\Validation\Rule::in($labels);
        }

        return $rules;
    }

    public function aggregates(): bool
    {
        return true;
    }

    public function summary(SurveyQuestion $question, iterable $rows): array
    {
        $counts = array_fill_keys($question->optionLabels(), 0);
        foreach ($rows as $row) {
            $json = $row->value_json ?? null;
            $key = is_array($json) && isset($json['choice']) ? (string) $json['choice'] : (string) $row->value;
            if (!array_key_exists($key, $counts)) {
                $counts[$key] = 0;
            }
            $counts[$key]++;
        }

        return ['counts' => $counts, 'average' => null];
    }
}
