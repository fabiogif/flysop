<?php

namespace App\Exports;

use App\Models\Survey;
use App\Services\SurveyService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SurveyResponsesExport implements FromArray, WithHeadings, ShouldAutoSize
{
    /**
     * @param  array{date_from?: ?string, date_to?: ?string}  $period
     */
    public function __construct(
        protected Survey $survey,
        protected array $period = []
    ) {
    }

    public function headings(): array
    {
        $headings = ['Resposta', 'Enviada em', 'E-mail'];
        foreach ($this->survey->questions as $question) {
            $headings[] = $question->prompt;
        }

        return $headings;
    }

    public function array(): array
    {
        $responses = app(SurveyService::class)
            ->responsesQuery($this->survey, $this->period)
            ->with('answers')
            ->get();

        $rows = [];
        foreach ($responses as $response) {
            $byQuestion = $response->answers->keyBy('survey_question_id');
            $row = [
                $response->id,
                optional($response->submitted_at)->format('d/m/Y H:i'),
                $response->respondent_email,
            ];
            foreach ($this->survey->questions as $question) {
                $answer = $byQuestion->get($question->id);
                $text = $answer->value ?? '';
                if ($answer && $answer->justification) {
                    $text .= ($text !== '' ? ' ' : '') . '(' . $answer->justification . ')';
                }
                $row[] = $text;
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
