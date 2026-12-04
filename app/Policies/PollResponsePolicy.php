<?php

namespace App\Policies;

use App\Models\PollResponse;
use App\Models\User;
use App\Policies\Concerns\Roles;

class PollResponsePolicy
{
    use Roles;

    public function exclude(User $user, PollResponse $response): bool { return $this->canManage($user); }
}
