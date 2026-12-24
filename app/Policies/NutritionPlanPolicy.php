<?php

namespace App\Policies;

use App\Models\NutritionPlan;
use App\Models\User;

class NutritionPlanPolicy
{
    public function view(User $user, NutritionPlan $plan): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->role === 'coach') {
            return $this->coachOwnsPlanOrClient($user, $plan);
        }

        if ($user->isIndependent()) {
            return (int) $plan->coach_id === (int) $user->id || (int) $plan->client_id === (int) $user->id;
        }

        if ($user->role === 'client') {
            return (int) $plan->client_id === (int) $user->id
                && $plan->status === NutritionPlan::STATUS_PUBLISHED;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || in_array($user->role, ['coach', 'independiente'], true);
    }

    public function update(User $user, NutritionPlan $plan): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->role === 'coach') {
            return $this->coachOwnsPlanOrClient($user, $plan);
        }

        if ($user->isIndependent()) {
            return (int) $plan->coach_id === (int) $user->id;
        }

        // El paciente nunca puede modificar la prescripción nutricional
        return false;
    }

    public function delete(User $user, NutritionPlan $plan): bool
    {
        return $this->update($user, $plan);
    }

    public function publish(User $user, NutritionPlan $plan): bool
    {
        return $this->update($user, $plan);
    }

    public function applySubstitution(User $user, NutritionPlan $plan): bool
    {
        return (int) $plan->client_id === (int) $user->id
            && $plan->status === NutritionPlan::STATUS_PUBLISHED;
    }

    protected function coachOwnsPlanOrClient(User $coach, NutritionPlan $plan): bool
    {
        if ((int) $plan->coach_id === (int) $coach->id || (int) $plan->client_id === (int) $coach->id) {
            return true;
        }

        if ($plan->client_id) {
            $client = $plan->relationLoaded('client') ? $plan->client : User::find($plan->client_id);
            if ($client && (int) $client->coach_id === (int) $coach->id) {
                return true;
            }
        }

        return false;
    }
}
