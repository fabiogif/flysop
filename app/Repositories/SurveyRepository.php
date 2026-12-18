<?php

namespace App\Repositories;

use App\Models\Survey;
use App\Repositories\Contracts\SurveyRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SurveyRepository implements SurveyRepositoryInterface
{
    public function find(int $id): ?Survey
    {
        return Survey::query()->find($id);
    }

    public function findByPublicToken(string $token): ?Survey
    {
        return Survey::query()
            ->with(['questions.choiceOptions', 'sections.questions.choiceOptions'])
            ->where('public_token', $token)
            ->first();
    }

    public function findAcceptingByPublicToken(string $token): ?Survey
    {
        return Survey::query()
            ->with(['questions.choiceOptions', 'sections.questions.choiceOptions'])
            ->accepting()
            ->where('public_token', $token)
            ->first();
    }

    public function paginateForTenant(int $tenantId, ?string $filter = null): LengthAwarePaginator
    {
        return Survey::query()
            ->where('tenant_id', $tenantId)
            ->withCount(['questions', 'responses'])
            ->when($filter, function ($query) use ($filter) {
                $query->where(function ($inner) use ($filter) {
                    $inner->where('title', 'ILIKE', '%' . $filter . '%')
                        ->orWhere('description', 'ILIKE', '%' . $filter . '%');
                });
            })
            ->orderByDesc('updated_at')
            ->paginate();
    }
}
