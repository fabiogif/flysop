<?php

namespace App\Policies;

use App\Models\Survey;
use App\Models\User;

/**
 * O Gate::before libera isAdmin() antes da policy. O controller chama view() direto
 * para o isolamento de tenant continuar valendo para o administrador da outra organização.
 */
class SurveyPolicy
{
    public function view(User $user, Survey $survey): bool
    {
        return (int) $user->tenant_id === (int) $survey->tenant_id;
    }
}
