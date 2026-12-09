<?php

namespace App\Policies;

use App\Models\KbArticle;
use App\Models\User;

class KbArticlePolicy
{
    public function view(User $user, KbArticle $article): bool
    {
        return $user->is_active;
    }

    public function update(User $user, KbArticle $article): bool
    {
        return $user->is_active;
    }

    public function publish(User $user, KbArticle $article): bool
    {
        return $user->isSupervisor();
    }
}
