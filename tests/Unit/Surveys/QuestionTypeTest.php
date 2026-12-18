<?php

namespace Tests\Unit\Surveys;

use App\Models\SurveyQuestion;
use App\Services\Survey\QuestionTypes\QuestionTypeFactory;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class QuestionTypeTest extends TestCase
{
    private QuestionTypeFactory $types;

    protected function setUp(): void
    {
        parent::setUp();
        $this->types = new QuestionTypeFactory();
    }

    public function test_each_type_accepts_a_valid_answer_and_rejects_an_invalid_one(): void
    {
        $file = UploadedFile::fake()->create('comprovante.pdf', 20, 'application/pdf');
        $badFile = UploadedFile::fake()->create('virus.exe', 20, 'application/octet-stream');

        $cases = [
            [SurveyQuestion::TYPE_TEXT, [], 'texto', str_repeat('a', 5001), 'texto'],
            [SurveyQuestion::TYPE_SHORT_TEXT, [], 'curto', str_repeat('a', 256), 'curto'],
            [SurveyQuestion::TYPE_NUMBER, [], '1,5', 'abc', '1.5'],
            [SurveyQuestion::TYPE_SINGLE_CHOICE, ['options' => ['Sim', 'Não']], 'Sim', 'Talvez', 'Sim'],
            [SurveyQuestion::TYPE_CHECKBOXES, ['options' => ['A', 'B']], ['A', 'B'], ['Z'], 'A, B'],
            [SurveyQuestion::TYPE_DROPDOWN, ['options' => ['Manhã', 'Tarde']], 'Tarde', 'Noite', 'Tarde'],
            [SurveyQuestion::TYPE_SCALE, ['config' => ['min' => 1, 'max' => 5]], '3', '9', '3'],
            [SurveyQuestion::TYPE_RATING, ['config' => ['max' => 5]], '4', '0', '4'],
            [SurveyQuestion::TYPE_DATE, [], '2026-12-18', '18/12/2026', '2026-12-18'],
            [SurveyQuestion::TYPE_TIME, [], '14:30', '25:00', '14:30'],
            [
                SurveyQuestion::TYPE_CHOICE_GRID,
                ['config' => ['rows' => ['Linha'], 'columns' => ['Sim', 'Não']]],
                ['Linha' => 'Sim'],
                ['Linha' => 'Talvez'],
                'Linha: Sim',
            ],
            [
                SurveyQuestion::TYPE_CHECKBOX_GRID,
                ['config' => ['rows' => ['Linha'], 'columns' => ['A', 'B']]],
                ['Linha' => ['A']],
                ['Linha' => ['Z']],
                'Linha: A',
            ],
            [SurveyQuestion::TYPE_FILE, [], $file, $badFile, 'comprovante.pdf'],
        ];

        foreach ($cases as [$type, $attributes, $valid, $invalid, $stored]) {
            $question = new SurveyQuestion(array_merge([
                'type' => $type,
                'prompt' => 'Pergunta',
                'required' => true,
            ], $attributes));
            $handler = $this->types->make($type);

            $this->assertNull($handler->error($question, $valid), $type);
            $this->assertNotNull($handler->error($question, $invalid), $type);
            $this->assertSame($stored, $handler->normalize($question, $valid)['value'], $type);
        }
    }

    public function test_other_choice_requires_text_and_stores_it(): void
    {
        $question = new SurveyQuestion([
            'type' => SurveyQuestion::TYPE_SINGLE_CHOICE,
            'prompt' => 'Motivo',
            'required' => true,
            'options' => ['Sim', 'Outro'],
            'config' => ['allow_other' => true],
        ]);
        $type = $this->types->make(SurveyQuestion::TYPE_SINGLE_CHOICE);

        $this->assertSame('Descreva a opção Outro.', $type->error($question, 'Outro', ''));
        $normalized = $type->normalize($question, 'Outro', 'detalhe');
        $this->assertSame('Outro: detalhe', $normalized['value']);
        $this->assertSame(['choice' => 'Outro', 'other' => 'detalhe'], $normalized['value_json']);
    }

    public function test_scale_summary_keeps_every_step_and_the_average(): void
    {
        $question = new SurveyQuestion([
            'type' => SurveyQuestion::TYPE_SCALE,
            'prompt' => 'Nota',
            'config' => ['min' => 1, 'max' => 5],
        ]);
        $rows = [
            (object) ['value' => '5', 'value_json' => null],
            (object) ['value' => '3', 'value_json' => null],
        ];

        $summary = $this->types->make(SurveyQuestion::TYPE_SCALE)->summary($question, $rows);

        $this->assertSame(['1' => 0, '2' => 0, '3' => 1, '4' => 0, '5' => 1], $summary['counts']);
        $this->assertSame(4.0, $summary['average']);
    }
}
