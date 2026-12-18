<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class DateType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_DATE;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        $date = \DateTime::createFromFormat('Y-m-d', trim((string) $value));
        if (!$date || $date->format('Y-m-d') !== trim((string) $value)) {
            return 'Informe uma data válida.';
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        return $this->stored(trim((string) $value));
    }

    public function rules(SurveyQuestion $question): array
    {
        return ['date_format:Y-m-d'];
    }
}
