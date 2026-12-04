<?php

namespace App\Policies;

use App\Models\ShortLink;
use App\Models\User;
use App\Policies\Concerns\Roles;

class ShortLinkPolicy
{
    use Roles;

    public function update(User $user, ShortLink $link): bool { return $this->canManage($user); }
    public function delete(User $user, ShortLink $link): bool { return $this->canManage($user); }
}
