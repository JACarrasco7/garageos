<?php

namespace App\Modules\Messaging\Services;

use App\Models\User;
use App\Modules\Community\Models\UserBlock;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;

class MessagingService
{
    public const DAILY_NEW_CONVERSATIONS = 10;

    public const REASON_BLOCKED = 'blocked';

    public const REASON_HIDDEN = 'hidden';

    public const REASON_CLOSED = 'closed';

    public const REASON_DAILY_LIMIT = 'daily_limit';

    /** Motivo por el que no se puede abrir una conversación nueva con alguien, o null si se puede. */
    public function startBlockReason(User $from, User $to): ?string
    {
        if ($from->is($to)) {
            return self::REASON_CLOSED;
        }

        if ($from->isBlockedWith($to)) {
            return self::REASON_BLOCKED;
        }

        if ($to->profile_hidden) {
            return self::REASON_HIDDEN;
        }

        if (! $to->acceptsMessagesFromOthers()) {
            return self::REASON_CLOSED;
        }

        if ($this->newConversationsToday($from) >= self::DAILY_NEW_CONVERSATIONS) {
            return self::REASON_DAILY_LIMIT;
        }

        return null;
    }

    /** Conversaciones que esta persona ha abierto hoy, de perfil o respondiendo anuncios. */
    public function newConversationsToday(User $from): int
    {
        return Conversation::query()
            ->where('buyer_id', $from->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    /**
     * Abre o reabre la conversación directa entre dos personas, sin anuncio.
     * Devuelve la conversación o el motivo por el que no se puede abrir.
     */
    public function openConversation(User $from, User $to): Conversation|string
    {
        $existing = Conversation::betweenUsers($from->id, $to->id)->first();

        if ($existing !== null) {
            if ($from->isBlockedWith($to)) {
                return self::REASON_BLOCKED;
            }

            if ($existing->status === 'blocked') {
                $this->reopenConversation($existing);
            }

            $existing->unarchive();

            return $existing;
        }

        $reason = $this->startBlockReason($from, $to);

        if ($reason !== null) {
            return $reason;
        }

        try {
            return Conversation::create([
                'buyer_id' => $from->id,
                'seller_id' => $to->id,
                'listing_id' => null,
                'subject' => null,
                'status' => 'active',
                'last_message_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Si la otra persona la ha abierto a la vez, se reutiliza la suya en vez de duplicarla.
            $existing = Conversation::betweenUsers($from->id, $to->id)->first();

            if ($existing === null || $from->isBlockedWith($to)) {
                return self::REASON_BLOCKED;
            }

            $existing->unarchive();

            return $existing;
        }
    }

    /** Abre o reutiliza la conversación de un anuncio. */
    public function openListingConversation(User $from, User $seller, int $listingId, string $subject): Conversation|string
    {
        $existing = Conversation::query()
            ->where('listing_id', $listingId)
            ->where(function ($query) use ($from, $seller) {
                $query->where('buyer_id', $from->id)->where('seller_id', $seller->id)
                    ->orWhere('buyer_id', $seller->id)->where('seller_id', $from->id);
            })
            ->first();

        if ($existing !== null) {
            if ($existing->status === 'blocked' || $from->isBlockedWith($seller)) {
                return self::REASON_BLOCKED;
            }

            return $existing;
        }

        $reason = $this->startBlockReason($from, $seller);

        if ($reason !== null) {
            return $reason;
        }

        return Conversation::create([
            'buyer_id' => $from->id,
            'seller_id' => $seller->id,
            'listing_id' => $listingId,
            'subject' => $subject,
            'status' => 'active',
            'last_message_at' => now(),
        ]);
    }

    /** Nunca se deja una conversación en activo si hay bloqueo entre sus dos personas. */
    public function reopenConversation(Conversation $conversation): bool
    {
        if (UserBlock::existsBetween($conversation->buyer_id, $conversation->seller_id)) {
            return false;
        }

        $conversation->forceFill(['status' => 'active'])->save();

        return true;
    }

    public function startErrorMessage(string $reason): string
    {
        return match ($reason) {
            self::REASON_BLOCKED => 'No puedes escribir a esta persona.',
            self::REASON_HIDDEN => 'Esta persona ha ocultado su perfil y no se le puede escribir.',
            self::REASON_DAILY_LIMIT => 'Has abierto el máximo de conversaciones nuevas hoy. Inténtalo mañana.',
            default => 'Esta persona no recibe mensajes.',
        };
    }

    /** Número de conversaciones abiertas sin leer para el menú. */
    public function unreadConversationsCount(int $userId): int
    {
        return Conversation::query()
            ->forUser($userId)
            ->notArchivedBy($userId)
            ->where('status', '!=', 'blocked')
            ->whereHas('messages', fn ($query) => $query->where('is_read', false)->where('sender_id', '!=', $userId))
            ->count();
    }

    /** Envía un mensaje en una conversación abierta. */
    public function sendMessage(Conversation $conversation, int $senderId, string $content): Message
    {
        if ($conversation->status === 'blocked') {
            throw new DomainException('No se puede escribir en esta conversación.');
        }

        $message = $conversation->messages()->create([
            'sender_id' => $senderId,
            'content' => $content,
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return $message;
    }

    public function markAllAsRead(int $userId, int $conversationId): void
    {
        Conversation::query()
            ->forUser($userId)
            ->whereKey($conversationId)
            ->first()?->messages()
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
    }
}
