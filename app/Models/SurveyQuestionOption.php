<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestionOption extends Model
{
    protected $fillable = [
        'survey_question_id',
        'label',
        'image_path',
        'is_other',
        'axis',
        'position',
    ];

    protected $casts = [
        'is_other' => 'boolean',
        'position' => 'integer',
    ];

    public function question()
    {
        return $this->belongsTo(SurveyQuestion::class, 'survey_question_id');
    }
}
