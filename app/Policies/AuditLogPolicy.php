<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\Roles;

class AuditLogPolicy
{
    use Roles;

    public function viewAny(User $user): bool { return $this->canView($user); }
}
