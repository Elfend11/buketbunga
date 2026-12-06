<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return (int) $conversation->user_id === (int) $user->id;
    }

    public function reply(User $user, Conversation $conversation): bool
    {
        return (int) $conversation->user_id === (int) $user->id;
    }
}
