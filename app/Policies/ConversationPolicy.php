<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Messaging\Models\Conversation;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->buyer_id === $user->id || $conversation->seller_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    /** Escribir exige ser participante, conversación abierta, sin bloqueo y sin suspensión. */
    public function reply(User $user, Conversation $conversation): bool
    {
        if ($conversation->buyer_id !== $user->id && $conversation->seller_id !== $user->id) {
            return false;
        }

        $other = $conversation->getOtherUser($user->id);

        return $other !== null
            && $conversation->status !== 'blocked'
            && ! $user->isSuspended()
            && ! $user->isBlockedWith($other);
    }

    public function delete(User $user, Conversation $conversation): bool
    {
        return $conversation->buyer_id === $user->id || $conversation->seller_id === $user->id;
    }
}
