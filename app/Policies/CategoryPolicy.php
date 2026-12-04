<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use App\Policies\Concerns\Roles;

class CategoryPolicy
{
    use Roles;

    // раздел категорий аналитику не нужен: в его правах его нет
    public function viewAny(User $user): bool { return $this->canManage($user); }
    public function create(User $user): bool { return $this->canManage($user); }
    public function update(User $user, Category $category): bool { return $this->canManage($user); }
    public function delete(User $user, Category $category): bool { return $this->canManage($user); }
}
