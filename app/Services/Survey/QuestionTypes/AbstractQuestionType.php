<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

abstract class AbstractQuestionType implements QuestionType
{
    public function isEmpty($value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        if (is_array($value)) {
            return count($value) === 0;
        }

        return false;
    }

    public function extraRules(SurveyQuestion $question): array
    {
        return [];
    }

    public function aggregates(): bool
    {
        return false;
    }

    public function summary(SurveyQuestion $question, iterable $rows): array
    {
        return ['counts' => [], 'average' => null];
    }

    /**
     * @param  mixed  $json
     * @return array{value: ?string, value_json: mixed}
     */
    protected function stored(?string $value, $json = null): array
    {
        return ['value' => $value, 'value_json' => $json];
    }
}
