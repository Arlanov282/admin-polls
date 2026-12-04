<?php

namespace App\Policies;

use App\Models\Poll;
use App\Models\User;
use App\Policies\Concerns\Roles;

class PollPolicy
{
    use Roles;

    public function viewAny(User $user): bool { return $this->canView($user); }
    public function view(User $user, Poll $poll): bool { return $this->canView($user); }
    public function create(User $user): bool { return $this->canManage($user); }
    public function update(User $user, Poll $poll): bool { return $this->canManage($user); }
    public function delete(User $user, Poll $poll): bool { return $this->canManage($user); }
    public function copy(User $user, Poll $poll): bool { return $this->canManage($user); }
    public function changeStatus(User $user, Poll $poll): bool { return $this->canManage($user); }
    public function manageLinks(User $user, Poll $poll): bool { return $this->canManage($user); }
    public function viewResponses(User $user, Poll $poll): bool { return $this->canView($user); }
    public function export(User $user, Poll $poll): bool { return $this->canView($user); }
    public function viewStats(User $user, Poll $poll): bool { return $this->canView($user); }
}
