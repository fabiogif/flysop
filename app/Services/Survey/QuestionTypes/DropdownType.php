<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

class DropdownType extends SingleChoiceType
{
    public function key(): string
    {
        return SurveyQuestion::TYPE_DROPDOWN;
    }
}
