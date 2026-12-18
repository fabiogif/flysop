<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class NumberType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_NUMBER;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        $number = str_replace(',', '.', trim((string) $value));
        if (!is_numeric($number)) {
            return 'Informe apenas números.';
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        return $this->stored(str_replace(',', '.', trim((string) $value)));
    }

    public function rules(SurveyQuestion $question): array
    {
        return ['regex:/^-?\d+([.,]\d+)?$/', 'max:30'];
    }
}
