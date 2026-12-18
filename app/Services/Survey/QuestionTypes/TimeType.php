<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class TimeType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_TIME;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        $time = \DateTime::createFromFormat('H:i', trim((string) $value));
        if (!$time || $time->format('H:i') !== trim((string) $value)) {
            return 'Informe um horário válido.';
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        return $this->stored(trim((string) $value));
    }

    public function rules(SurveyQuestion $question): array
    {
        return ['date_format:H:i'];
    }
}
