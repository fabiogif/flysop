<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;
use InvalidArgumentException;

class QuestionTypeFactory
{
    public function make(string $type): QuestionType
    {
        switch ($type) {
            case SurveyQuestion::TYPE_TEXT:
                return new ParagraphType();
            case SurveyQuestion::TYPE_SHORT_TEXT:
                return new ShortTextType();
            case SurveyQuestion::TYPE_NUMBER:
                return new NumberType();
            case SurveyQuestion::TYPE_SINGLE_CHOICE:
                return new SingleChoiceType();
            case SurveyQuestion::TYPE_CHECKBOXES:
                return new CheckboxesType();
            case SurveyQuestion::TYPE_DROPDOWN:
                return new DropdownType();
            case SurveyQuestion::TYPE_SCALE:
                return new LinearScaleType();
            case SurveyQuestion::TYPE_RATING:
                return new RatingType();
            case SurveyQuestion::TYPE_CHOICE_GRID:
                return new ChoiceGridType();
            case SurveyQuestion::TYPE_CHECKBOX_GRID:
                return new CheckboxGridType();
            case SurveyQuestion::TYPE_DATE:
                return new DateType();
            case SurveyQuestion::TYPE_TIME:
                return new TimeType();
            case SurveyQuestion::TYPE_FILE:
                return new FileType();
            default:
                throw new InvalidArgumentException('Tipo de pergunta desconhecido: ' . $type);
        }
    }
}
