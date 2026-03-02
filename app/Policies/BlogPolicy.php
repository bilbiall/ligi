<?php

namespace App\Policies;

use App\Models\Blog;
use App\Models\User;

class BlogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canPostBlogs();
    }

    public function view(User $user, Blog $blog): bool
    {
        return $blog->status === Blog::STATUS_APPROVED
            || $blog->user_id === $user->id
            || $user->role === User::ROLE_COACH;
    }

    public function create(User $user): bool
    {
        return $user->canPostBlogs();
    }

    public function update(User $user, Blog $blog): bool
    {
        if ($user->role === User::ROLE_COACH) {
            return true;
        }

        return $blog->user_id === $user->id && $blog->status !== Blog::STATUS_APPROVED;
    }

    public function delete(User $user, Blog $blog): bool
    {
        if ($user->role === User::ROLE_COACH) {
            return true;
        }

        return $blog->user_id === $user->id && $blog->status !== Blog::STATUS_APPROVED;
    }

    public function approve(User $user): bool
    {
        return $user->role === User::ROLE_COACH;
    }
}
