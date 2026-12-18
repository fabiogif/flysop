<?php

namespace App\Services;

use App\Models\Survey;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Models\SurveyResponse;
use App\Models\SurveyResponseFile;
use App\Models\SurveySection;
use App\Models\User;
use App\Repositories\Contracts\SurveyRepositoryInterface;
use App\Services\Survey\HtmlSanitizer;
use App\Services\Survey\QuestionTypes\QuestionTypeFactory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class SurveyService
{
    public const ALREADY_ANSWERED = 'Você já respondeu esta pesquisa.';

    public function __construct(
        protected SurveyRepositoryInterface $surveys,
        protected QuestionTypeFactory $types,
        protected HtmlSanitizer $html
    ) {
    }

    /**
     * Sem DB::transaction() envolvendo múltiplos statements — em produção (Fly.io) a
     * conexão passa por um pooler local (PgCat/PgBouncer-style, 127.0.0.1:5432) em modo
     * transaction-pooling, que não sustenta corretamente uma transação client-side com
     * vários statements: o erro real de um statement é atribuído ao statement SEGUINTE
     * ("SQLSTATE[25P02]: current transaction is aborted"), mesmo quando cada statement
     * individualmente é válido (confirmado: a mesma sequência roda sem erro no Postgres
     * direto do docker-compose.dev.yml, sem pooler). Mesmo padrão já usado nas migrations
     * (ver $withinTransaction = false em database/migrations/2026_08_10_203210_*). Custo
     * aceito: uma falha real no meio da sincronização de perguntas pode deixar a pesquisa
     * sem todas as perguntas — recuperável reabrindo a edição, não há efeito colateral
     * externo (notificação, cobrança etc.) que exija atomicidade forte aqui.
     */
    public function createSurvey(array $data, User $user): Survey
    {
        $survey = Survey::create(array_merge($this->attributesFrom($data, true), [
            'tenant_id' => $user->tenant_id,
        ]));

        $this->syncQuestions($survey, $data['questions'] ?? []);

        return $survey->load('questions');
    }

    public function updateSurvey(Survey $survey, array $data): Survey
    {
        $survey->update($this->attributesFrom($data, false));
        $this->syncQuestions($survey, $data['questions'] ?? []);

        return $survey->fresh('questions');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesFrom(array $data, bool $defaultActive): array
    {
        if (!empty($data['status']) && in_array($data['status'], Survey::STATUSES, true)) {
            $status = $data['status'];
        } else {
            $active = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $defaultActive;
            $status = $active ? Survey::STATUS_PUBLISHED : Survey::STATUS_CLOSED;
        }

        return [
            'title' => $data['title'],
            'description' => $this->html->clean($data['description'] ?? null),
            'status' => $status,
            'is_active' => $status === Survey::STATUS_PUBLISHED,
            'confirmation_message' => $this->html->clean($data['confirmation_message'] ?? null),
            'collect_email' => (bool) ($data['collect_email'] ?? false),
            'limit_one_response' => array_key_exists('limit_one_response', $data)
                ? (bool) $data['limit_one_response']
                : true,
            'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? false),
            'opens_at' => $data['opens_at'] ?? null,
            'closes_at' => $data['closes_at'] ?? null,
        ];
    }

    /**
     * Atualiza no lugar as perguntas que voltaram com id, cria as novas e apaga só as
     * removidas. Apagar todas e recriar disparava o cascade de survey_answers.
     * O id só é aceito se pertencer a esta pesquisa.
     */
    public function syncQuestions(Survey $survey, array $questions): void
    {
        $existing = $survey->questions()->get()->keyBy('id');
        $existingSections = $survey->sections()->get();
        $sectionIdsByKey = [];
        $keptQuestionIds = [];
        $keptSectionIds = [];

        foreach (array_values($questions) as $index => $question) {
            $sectionTitle = trim((string) ($question['section_title'] ?? '')) ?: 'Perguntas';
            $sectionKey = mb_strtolower($sectionTitle);
            if (!isset($sectionIdsByKey[$sectionKey])) {
                $section = null;
                $postedSectionId = (int) ($question['section_id'] ?? 0);
                if ($postedSectionId) {
                    $section = $existingSections->firstWhere('id', $postedSectionId);
                }
                if (!$section) {
                    $section = $existingSections->first(function (SurveySection $candidate) use ($sectionKey, $keptSectionIds) {
                        return mb_strtolower($candidate->title) === $sectionKey
                            && !in_array($candidate->id, $keptSectionIds, true);
                    });
                }
                if ($section) {
                    $section->update([
                        'title' => $sectionTitle,
                        'position' => count($sectionIdsByKey),
                    ]);
                } else {
                    $section = $survey->sections()->create([
                        'title' => $sectionTitle,
                        'position' => count($sectionIdsByKey),
                    ]);
                    $existingSections->push($section);
                }
                $sectionIdsByKey[$sectionKey] = $section->id;
                $keptSectionIds[] = $section->id;
            }

            $type = $question['type'];
            $attributes = [
                'section_id' => $sectionIdsByKey[$sectionKey],
                'type' => $type,
                'prompt' => $question['prompt'],
                'description' => $this->html->clean($question['description'] ?? null),
                'options' => $this->choiceLabels($type, $question),
                'config' => $this->configFor($type, $question),
                'required' => (bool) ($question['required'] ?? true),
                'allow_justification' => $type === SurveyQuestion::TYPE_SINGLE_CHOICE
                    && (bool) ($question['allow_justification'] ?? false),
                'sort_order' => (int) ($question['sort_order'] ?? $index),
            ];

            $current = $existing->get((int) ($question['id'] ?? 0));
            if (isset($question['image']) && $question['image'] instanceof UploadedFile && $question['image']->isValid()) {
                $attributes['image_path'] = $question['image']->store('surveys/' . $survey->id, 'public');
            }

            if ($current) {
                $current->update($attributes);
                $saved = $current;
                $keptQuestionIds[] = $current->id;
            } else {
                $saved = $survey->questions()->create($attributes);
            }

            $this->syncOptions($saved, $question);
        }

        $removedIds = $existing->keys()->diff($keptQuestionIds);
        if ($removedIds->isNotEmpty()) {
            SurveyQuestion::whereIn('id', $removedIds)->delete();
        }

        $survey->sections()->whereNotIn('id', $keptSectionIds ?: [0])->delete();
    }

    /**
     * @return array<int, string>|null
     */
    private function choiceLabels(string $type, array $question): ?array
    {
        if (!in_array($type, SurveyQuestion::CHOICE_TYPES, true)) {
            return null;
        }

        $labels = array_values(array_filter(array_map(
            fn ($option) => trim((string) $option),
            $question['options'] ?? []
        ), fn ($option) => $option !== ''));

        if (!empty($question['allow_other']) && !in_array('Outro', $labels, true)) {
            $labels[] = 'Outro';
        }

        return $labels;
    }

    private function configFor(string $type, array $question): ?array
    {
        if ($type === SurveyQuestion::TYPE_SCALE) {
            return [
                'min' => (int) ($question['scale_min'] ?? 1),
                'max' => (int) ($question['scale_max'] ?? 5),
            ];
        }

        if ($type === SurveyQuestion::TYPE_RATING) {
            return ['max' => (int) ($question['scale_max'] ?? 5)];
        }

        if ($type === SurveyQuestion::TYPE_FILE) {
            return ['max_kb' => 5120, 'mimes' => ['jpg', 'jpeg', 'png', 'pdf']];
        }

        if (in_array($type, SurveyQuestion::GRID_TYPES, true)) {
            return [
                'rows' => array_values($question['grid_rows'] ?? []),
                'columns' => array_values($question['grid_columns'] ?? []),
            ];
        }

        if (in_array($type, SurveyQuestion::CHOICE_TYPES, true)) {
            return ['allow_other' => (bool) ($question['allow_other'] ?? false)];
        }

        return null;
    }

    private function syncOptions(SurveyQuestion $question, array $payload): void
    {
        $question->choiceOptions()->delete();
        $rows = [];

        if (in_array($question->type, SurveyQuestion::CHOICE_TYPES, true)) {
            foreach ($question->options ?? [] as $position => $label) {
                $rows[] = [
                    'label' => $label,
                    'is_other' => !empty($payload['allow_other']) && $label === 'Outro',
                    'axis' => 'choice',
                    'position' => $position,
                ];
            }
        }

        if (in_array($question->type, SurveyQuestion::GRID_TYPES, true)) {
            foreach (($question->config['rows'] ?? []) as $position => $label) {
                $rows[] = ['label' => $label, 'is_other' => false, 'axis' => 'row', 'position' => $position];
            }
            foreach (($question->config['columns'] ?? []) as $position => $label) {
                $rows[] = ['label' => $label, 'is_other' => false, 'axis' => 'column', 'position' => $position];
            }
        }

        foreach ($rows as $row) {
            $question->choiceOptions()->create($row);
        }
    }

    /**
     * @param  array{date_from?: ?string, date_to?: ?string}  $period
     */
    public function responsesQuery(Survey $survey, array $period = []): HasMany
    {
        return $survey->responses()
            ->when($period['date_from'] ?? null, fn ($q, $from) => $q->where('submitted_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($period['date_to'] ?? null, fn ($q, $to) => $q->where('submitted_at', '<=', Carbon::parse($to)->endOfDay()));
    }

    /**
     * @param  array{date_from?: ?string, date_to?: ?string}  $period
     * @return array<int, array{question: SurveyQuestion, total: int, counts: array<string, int>, average: ?float}>
     */
    public function summarize(Survey $survey, array $period = []): array
    {
        $survey->loadMissing('questions.choiceOptions');
        $questions = $survey->questions;
        $responseIds = $this->responsesQuery($survey, $period)->reorder()->select('id');

        $totals = SurveyAnswer::query()
            ->whereIn('survey_response_id', $responseIds)
            ->whereIn('survey_question_id', $questions->pluck('id'))
            ->selectRaw('survey_question_id, count(*) as total')
            ->groupBy('survey_question_id')
            ->pluck('total', 'survey_question_id');

        $aggregateIds = $questions
            ->filter(fn (SurveyQuestion $question) => $this->types->make($question->type)->aggregates())
            ->pluck('id');

        $byQuestion = SurveyAnswer::query()
            ->whereIn('survey_response_id', $responseIds)
            ->whereIn('survey_question_id', $aggregateIds)
            ->get(['survey_question_id', 'value', 'value_json'])
            ->groupBy('survey_question_id');

        return $questions->map(function (SurveyQuestion $question) use ($totals, $byQuestion) {
            $summary = $this->types->make($question->type)->summary(
                $question,
                $byQuestion->get($question->id, collect())
            );

            return [
                'question' => $question,
                'total' => (int) ($totals[$question->id] ?? 0),
                'counts' => $summary['counts'],
                'average' => $summary['average'],
            ];
        })->values()->all();
    }

    public function findActiveByToken(string $token): ?Survey
    {
        return $this->surveys->findAcceptingByPublicToken($token);
    }

    public function findByToken(string $token): ?Survey
    {
        return $this->surveys->findByPublicToken($token);
    }

    public function orderedForDisplay(Survey $survey, ?int $seed = null): Survey
    {
        $survey->loadMissing(['sections.questions.choiceOptions', 'questions.choiceOptions']);
        if ($seed === null || !$survey->shuffle_questions) {
            return $survey;
        }

        $sort = function ($question) use ($seed) {
            return sprintf('%u', crc32($seed . '-' . $question->id));
        };

        if ($survey->sections->isNotEmpty()) {
            $survey->sections->each(function (SurveySection $section) use ($sort) {
                $section->setRelation('questions', $section->questions->sortBy($sort)->values());
            });
        }

        $survey->setRelation('questions', $survey->questions->sortBy($sort)->values());

        return $survey;
    }

    public function respondentKey(?string $identity): ?string
    {
        return $identity ? hash_hmac('sha256', $identity, (string) config('app.key')) : null;
    }

    public function hasResponded(Survey $survey, ?string $respondentKey): bool
    {
        return $survey->limitsOneResponse()
            && $respondentKey !== null
            && $survey->responses()->where('respondent_key', $respondentKey)->exists();
    }

    /**
     * @return array<int, int>
     */
    public function answeredSurveyIds(?string $respondentKey): array
    {
        if ($respondentKey === null) {
            return [];
        }

        return SurveyResponse::where('respondent_key', $respondentKey)->pluck('survey_id')->all();
    }

    /**
     * @param  array<int|string, mixed>  $answers
     * @param  array{ip?: ?string, justifications?: array<int|string, mixed>, others?: array<int|string, mixed>, respondent_key?: ?string, email?: ?string}  $meta
     */
    public function submitResponse(Survey $survey, array $answers, array $meta = []): SurveyResponse
    {
        $justifications = $meta['justifications'] ?? [];
        $others = $meta['others'] ?? [];
        $respondentKey = $meta['respondent_key'] ?? null;

        if (!$survey->acceptsResponses()) {
            throw ValidationException::withMessages([
                'survey' => 'Esta pesquisa está encerrada.',
            ]);
        }

        if ($this->hasResponded($survey, $respondentKey)) {
            throw ValidationException::withMessages([
                'survey' => self::ALREADY_ANSWERED,
            ]);
        }

        $survey->loadMissing('questions.choiceOptions');
        $questions = $survey->questions->keyBy('id');
        $normalizedByQuestionId = [];
        $files = [];

        foreach ($questions as $questionId => $question) {
            $type = $this->types->make($question->type);
            $raw = $answers[$questionId] ?? null;
            $other = is_string($others[$questionId] ?? null) ? $others[$questionId] : null;

            if ($type->isEmpty($raw)) {
                if ($question->required) {
                    throw ValidationException::withMessages([
                        "answers.{$questionId}" => 'Esta pergunta é obrigatória.',
                    ]);
                }
                continue;
            }

            $error = $type->error($question, $raw, $other);
            if ($error) {
                throw ValidationException::withMessages([
                    "answers.{$questionId}" => $error,
                ]);
            }

            $normalizedByQuestionId[$questionId] = $type->normalize($question, $raw, $other);
            if ($raw instanceof UploadedFile) {
                $files[$questionId] = $raw;
            }
        }

        try {
            $response = SurveyResponse::create([
                'survey_id' => $survey->id,
                'respondent_key' => $survey->limitsOneResponse() ? $respondentKey : null,
                'respondent_email' => $survey->collect_email ? ($meta['email'] ?? null) : null,
                'submitted_at' => now(),
                'ip' => $meta['ip'] ?? null,
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23505') {
                throw ValidationException::withMessages(['survey' => self::ALREADY_ANSWERED]);
            }
            throw $e;
        }

        foreach ($normalizedByQuestionId as $questionId => $normalized) {
            $justification = null;
            if ($questions[$questionId]->allow_justification && is_string($justifications[$questionId] ?? null)) {
                $justification = mb_substr(trim($justifications[$questionId]), 0, 2000) ?: null;
            }

            SurveyAnswer::create([
                'survey_response_id' => $response->id,
                'survey_question_id' => $questionId,
                'value' => $normalized['value'],
                'value_json' => $normalized['value_json'],
                'justification' => $justification,
            ]);
        }

        foreach ($files as $questionId => $file) {
            $path = $file->store('survey-responses/' . $survey->id, 'local');
            SurveyResponseFile::create([
                'survey_response_id' => $response->id,
                'survey_question_id' => $questionId,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize() ?: 0,
            ]);
        }

        return $response->load('answers');
    }

    public function toggleActive(Survey $survey): Survey
    {
        $nextActive = !$survey->is_active;
        $survey->update([
            'is_active' => $nextActive,
            'status' => $nextActive ? Survey::STATUS_PUBLISHED : Survey::STATUS_CLOSED,
        ]);

        return $survey->fresh();
    }
}
