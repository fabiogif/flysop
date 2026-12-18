<?php

namespace App\Services\Survey\QuestionTypes;

use App\Models\SurveyQuestion;

interface QuestionType
{
    public function key(): string;

    /**
     * @param  mixed  $value
     */
    public function isEmpty($value): bool;

    /**
     * @param  mixed  $value
     */
    public function error(SurveyQuestion $question, $value, ?string $other = null): ?string;

    /**
     * @param  mixed  $value
     * @return array{value: ?string, value_json: mixed}
     */
    public function normalize(SurveyQuestion $question, $value, ?string $other = null): array;

    /**
     * Regras do campo answers.{id}, sem required/nullable.
     *
     * @return array<int, mixed>
     */
    public function rules(SurveyQuestion $question): array;

    /**
     * Regras extras com a chave completa (grades e listas).
     *
     * @return array<string, mixed>
     */
    public function extraRules(SurveyQuestion $question): array;

    public function aggregates(): bool;

    /**
     * @param  iterable<int, object>  $rows
     * @return array{counts: array<string, int>, average: ?float}
     */
    public function summary(SurveyQuestion $question, iterable $rows): array;
}
