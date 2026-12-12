<?php

namespace App\Policies;

use App\Models\DirectChat;
use App\Models\User;

/**
 * Row-level security policy for private 1-on-1 direct chats.
 */
class DirectChatPolicy
{
    public function view(User $user, DirectChat $chat): bool
    {
        return $user->account_status === 'active'
            && ($chat->owner_id === $user->id || $chat->participant_id === $user->id);
    }

    public function sendMessage(User $user, DirectChat $chat): bool
    {
        return $this->view($user, $chat);
    }
}
