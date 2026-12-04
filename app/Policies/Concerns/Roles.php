<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait Roles
{
    /** просмотр — администратор и аналитик */
    protected function canView(User $user): bool
    {
        return $user->isAdmin() || $user->isAnalyst();
    }

    /** любые изменения — только администратор */
    protected function canManage(User $user): bool
    {
        return $user->isAdmin();
    }
}
