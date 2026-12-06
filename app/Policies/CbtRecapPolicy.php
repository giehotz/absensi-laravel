<?php

namespace App\Policies;

use App\Models\Cbt\CbtRecap;
use App\Models\User;
use App\Services\Cbt\CbtRekapScopeService;

class CbtRecapPolicy
{
    public function __construct(
        private readonly CbtRekapScopeService $scopeService,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->scopeService->hasFullAccess($user)
            || ($user->isGuru() && $user->teacher !== null);
    }

    public function view(User $user, CbtRecap $recap): bool
    {
        return $this->scopeService->canViewRecap($user, $recap);
    }

    public function export(User $user, CbtRecap $recap): bool
    {
        return $this->view($user, $recap);
    }

    public function katrol(User $user, CbtRecap $recap): bool
    {
        if ($user->isKepala()) {
            return false;
        }

        return $this->view($user, $recap);
    }

    public function delete(User $user, CbtRecap $recap): bool
    {
        return $this->scopeService->canDeleteRecap($user, $recap);
    }
}
