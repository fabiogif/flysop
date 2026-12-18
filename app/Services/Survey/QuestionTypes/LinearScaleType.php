<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class LinearScaleType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_SCALE;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        [$min, $max] = $question->scaleBounds();
        if (!is_numeric($value) || (int) $value < $min || (int) $value > $max) {
            return "Informe um valor de {$min} a {$max}.";
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        return $this->stored((string) (int) $value);
    }

    public function rules(SurveyQuestion $question): array
    {
        [$min, $max] = $question->scaleBounds();

        return ['integer', 'min:' . $min, 'max:' . $max];
    }

    public function aggregates(): bool
    {
        return true;
    }

    public function summary(SurveyQuestion $question, iterable $rows): array
    {
        [$min, $max] = $question->scaleBounds();
        $counts = [];
        for ($i = $min; $i <= $max; $i++) {
            $counts[(string) $i] = 0;
        }

        $weighted = 0;
        $total = 0;
        foreach ($rows as $row) {
            $key = (string) $row->value;
            if (!array_key_exists($key, $counts)) {
                continue;
            }
            $counts[$key]++;
            $weighted += (int) $key;
            $total++;
        }

        return [
            'counts' => $counts,
            'average' => $total > 0 ? round($weighted / $total, 2) : null,
        ];
    }
}
