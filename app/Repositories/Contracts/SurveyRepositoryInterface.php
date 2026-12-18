<?php

namespace App\Repositories\Contracts;

use App\Models\Survey;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SurveyRepositoryInterface
{
    public function find(int $id): ?Survey;

    public function findByPublicToken(string $token): ?Survey;

    public function findAcceptingByPublicToken(string $token): ?Survey;

    public function paginateForTenant(int $tenantId, ?string $filter = null): LengthAwarePaginator;
}
