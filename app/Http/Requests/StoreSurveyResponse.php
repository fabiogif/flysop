<?php

namespace App\Http\Requests;

use App\Models\Survey;
use App\Services\Survey\QuestionTypes\QuestionTypeFactory;
use Illuminate\Foundation\Http\FormRequest;

class StoreSurveyResponse extends FormRequest
{
    protected ?Survey $surveyModel = null;

    public function authorize(): bool
    {
        return true;
    }

    public function survey(): ?Survey
    {
        if ($this->surveyModel) {
            return $this->surveyModel;
        }

        $token = $this->route('token');
        $this->surveyModel = Survey::with('questions.choiceOptions')
            ->where('public_token', $token)
            ->first();

        return $this->surveyModel;
    }

    public function rules(): array
    {
        $survey = $this->survey();
        if (!$survey) {
            return [];
        }

        $rules = [
            'device_id' => ['nullable', 'string', 'max:64'],
            'answers' => ['nullable', 'array'],
            'justifications' => ['nullable', 'array'],
            'justifications.*' => ['nullable', 'string', 'max:2000'],
            'other' => ['nullable', 'array'],
            'other.*' => ['nullable', 'string', 'max:255'],
            'company_website' => ['nullable', 'string', 'max:0'],
        ];

        if ($survey->collect_email) {
            $rules['respondent_email'] = ['required', 'email', 'max:255'];
        }

        $factory = app(QuestionTypeFactory::class);
        foreach ($survey->questions as $question) {
            $type = $factory->make($question->type);
            $rules["answers.{$question->id}"] = array_merge(
                [$question->required ? 'required' : 'nullable'],
                $type->rules($question)
            );
            foreach ($type->extraRules($question) as $key => $rule) {
                $rules[$key] = $rule;
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'answers.*.required' => 'Esta pergunta é obrigatória.',
            'answers.*.in' => 'Selecione uma das opções disponíveis.',
            'answers.*.min' => 'Informe um valor dentro da escala.',
            'answers.*.max' => 'Informe um valor válido.',
            'answers.*.integer' => 'Informe um número inteiro.',
            'company_website.max' => 'Não foi possível enviar a resposta.',
            'answers.*.regex' => 'Informe apenas números.',
            'justifications.*.max' => 'A justificativa deve ter no máximo 2000 caracteres.',
        ];
    }
}
