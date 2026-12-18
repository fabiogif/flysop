<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class RatingType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_RATING;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        $max = $question->ratingMax();
        if (!is_numeric($value) || (int) $value < 1 || (int) $value > $max) {
            return "Informe uma nota de 1 a {$max}.";
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        return $this->stored((string) (int) $value);
    }

    public function rules(SurveyQuestion $question): array
    {
        return ['integer', 'min:1', 'max:' . $question->ratingMax()];
    }

    public function aggregates(): bool
    {
        return true;
    }

    public function summary(SurveyQuestion $question, iterable $rows): array
    {
        $max = $question->ratingMax();
        $counts = [];
        for ($i = 1; $i <= $max; $i++) {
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
