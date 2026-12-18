<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class ShortTextType extends AbstractQuestionType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_SHORT_TEXT;
    }

    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string
    {
        if (!is_scalar($value)) {
            return 'Informe um texto.';
        }

        if (mb_strlen(trim((string) $value)) > 255) {
            return 'O texto deve ter no máximo 255 caracteres.';
        }

        return null;
    }

    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array
    {
        return $this->stored(trim((string) $value));
    }

    public function rules(SurveyQuestion $question): array
    {
        return ['string', 'max:255'];
    }
}
