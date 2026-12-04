<?php

namespace App\Policies;

use App\Models\ApiToken;
use App\Models\User;
use App\Policies\Concerns\Roles;

class ApiTokenPolicy
{
    use Roles;

    public function viewAny(User $user): bool { return $this->canManage($user); }
    public function create(User $user): bool { return $this->canManage($user); }
    public function delete(User $user, ApiToken $token): bool { return $this->canManage($user); }
}
