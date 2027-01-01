<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\NewMessageMail;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Support\UserMailer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MessagingController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $userId = $request->user()->id;

        $conversations = Conversation::query()
            ->forUser($userId)
            ->notArchivedBy($userId)
            ->where('status', '!=', 'blocked')
            ->with(['buyer:id,name', 'seller:id,name', 'listing:id,title', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($query) => $query->where('is_read', false)->where('sender_id', '!=', $userId)])
            ->orderByDesc('last_message_at')
            ->limit(100)
            ->get()
            ->map(fn (Conversation $conversation) => [
                'id' => $conversation->id,
                'title' => $conversation->listing?->title ?? $conversation->subject,
                'with' => $conversation->getOtherUser($userId)->shortName(),
                'last' => $conversation->latestMessage?->content,
                'last_at' => $conversation->last_message_at?->toIso8601String(),
                'unread' => $conversation->unread_count,
            ]);

        return Inertia::render('Messaging/Index', ['conversations' => $conversations]);
    }

    public function show(Request $request, Conversation $conversation): InertiaResponse
    {
        $this->authorize('view', $conversation);

        $userId = $request->user()->id;
        $conversation->load(['buyer:id,name', 'seller:id,name', 'listing:id,title', 'messages']);
        $conversation->markAsRead($userId);

        return Inertia::render('Messaging/Show', [
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->listing?->title ?? $conversation->subject,
                'listing_id' => $conversation->listing?->id,
                'with' => $conversation->getOtherUser($userId)->shortName(),
            ],
            'messages' => $conversation->messages->map(fn (Message $message) => [
                'id' => $message->id,
                'content' => $message->content,
                'mine' => $message->sender_id === $userId,
                'sent_at' => $message->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'listing_id' => ['required', 'exists:marketplace_listings,id'],
            'message' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $listing = MarketplaceListing::findOrFail($validated['listing_id']);

        if ($listing->user_id === auth()->id()) {
            return back()->with('error', 'Este anuncio es tuyo.');
        }

        abort_unless($listing->status === 'active', 404);

        $conversation = Conversation::firstOrCreate(
            [
                'buyer_id' => auth()->id(),
                'seller_id' => $listing->user_id,
                'listing_id' => $listing->id,
            ],
            [
                'subject' => $listing->title,
                'status' => 'active',
                'last_message_at' => now(),
            ]
        );

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => auth()->id(),
            'content' => $validated['message'],
        ]);

        $conversation->update(['last_message_at' => now(), 'status' => 'active']);
        $this->notify($conversation, $message);

        return redirect()->route('messaging.show', $conversation)
            ->with('success', 'Mensaje enviado.');
    }

    public function reply(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => auth()->id(),
            'content' => $validated['message'],
        ]);

        $conversation->update(['last_message_at' => now(), 'status' => 'active']);
        $this->notify($conversation, $message);

        return back();
    }

    public function markAsRead(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $conversation->markAsRead(auth()->id());

        return response()->json(['success' => true]);
    }

    public function archive(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $conversation->archiveFor($request->user()->id);

        return redirect()->route('messaging.index')
            ->with('success', 'Conversación archivada');
    }

    private function notify(Conversation $conversation, Message $message): void
    {
        $sender = auth()->user();
        $recipient = $conversation->getOtherUser($sender->id);

        Notification::create([
            'user_id' => $recipient->id,
            'type' => 'mensaje',
            'title' => "Mensaje de {$sender->shortName()}",
            'body' => $conversation->subject ?? 'Nuevo mensaje',
            'channel' => 'in_app',
            'data' => ['url' => route('messaging.show', $conversation, false)],
        ]);

        $message->loadMissing('sender');

        UserMailer::queue(
            $recipient,
            new NewMessageMail($recipient, $message),
            'mensaje',
            'mensaje:'.$message->id,
        );
    }
}
