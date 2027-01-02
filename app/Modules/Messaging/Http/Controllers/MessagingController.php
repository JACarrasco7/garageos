<?php

namespace App\Modules\Messaging\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\NewMessageMail;
use App\Models\User;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Community\Services\BlockService;
use App\Modules\Marketplace\Models\MarketplaceListing;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Services\MessagingService;
use App\Support\UserMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MessagingController extends Controller
{
    public function __construct(
        private readonly MessagingService $messaging,
        private readonly BlockService $blocks,
    ) {}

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

        $other = $conversation->getOtherUser($userId);

        return Inertia::render('Messaging/Show', [
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->listing?->title ?? $conversation->subject,
                'listing_id' => $conversation->listing?->id,
                'with' => $other->shortName(),
                'other_id' => $other->id,
                'blocked' => $conversation->status === 'blocked' || $request->user()->isBlockedWith($other),
                'suspended' => $request->user()->isSuspended(),
            ],
            'messages' => $conversation->messages->map(fn (Message $message) => [
                'id' => $message->id,
                'content' => $message->content,
                'mine' => $message->sender_id === $userId,
                'sent_at' => $message->created_at->toIso8601String(),
            ]),
        ]);
    }

    /** «Escribir» desde el perfil de otro aficionado: abre o reabre la conversación. */
    public function start(Request $request, User $user): RedirectResponse
    {
        $viewer = $request->user();

        if ($viewer->isSuspended()) {
            return back()->with('error', 'No puedes escribir mientras tu cuenta está suspendida.');
        }

        if ($viewer->is($user) || $user->profile_hidden) {
            abort(404);
        }

        $result = $this->messaging->openConversation($viewer, $user);

        if (is_string($result)) {
            return back()->with('error', $this->messaging->startErrorMessage($result));
        }

        return redirect()->route('messaging.show', $result);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'listing_id' => ['required', 'exists:marketplace_listings,id'],
            'message' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $user = $request->user();

        if ($user->isSuspended()) {
            return back()->with('error', 'No puedes escribir mientras tu cuenta está suspendida.');
        }

        $listing = MarketplaceListing::findOrFail($validated['listing_id']);

        if ($listing->user_id === $user->id) {
            return back()->with('error', 'Este anuncio es tuyo.');
        }

        abort_unless($listing->status === 'active', 404);

        $seller = User::findOrFail($listing->user_id);

        $conversation = $this->messaging->openListingConversation($user, $seller, $listing->id, $listing->title);

        if (is_string($conversation)) {
            return back()->with('error', $this->messaging->startErrorMessage($conversation));
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'content' => $validated['message'],
        ]);

        $conversation->unarchive();
        $conversation->update(['last_message_at' => now()]);
        $this->notify($conversation, $message);

        return redirect()->route('messaging.show', $conversation)
            ->with('success', 'Mensaje enviado.');
    }

    public function reply(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('view', $conversation);

        if ($request->user()->isSuspended()) {
            return back()->with('error', 'No puedes escribir mientras tu cuenta está suspendida.');
        }

        Gate::authorize('reply', $conversation);

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $request->user()->id,
            'content' => $validated['message'],
        ]);

        $conversation->unarchive();
        $conversation->update(['last_message_at' => now()]);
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

    /** Denuncia la conversación entera: moderación ve solo los últimos 20 mensajes. */
    public function report(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('view', $conversation);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Cuéntanos qué pasa con esta conversación.',
            'reason.min' => 'Cuéntanos un poco más de qué pasa con esta conversación.',
            'reason.max' => 'El motivo no puede tener más de 500 caracteres.',
        ]);

        $conversation->reports()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['reason' => $validated['reason']],
        );

        return back()->with('success', 'Denuncia enviada. Gracias, la revisaremos.');
    }

    /** Bloquear desde la conversación: aplica el bloqueo y la cierra. */
    public function block(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('view', $conversation);

        $other = $conversation->getOtherUser($request->user()->id);

        $this->blocks->block($request->user(), $other);

        return redirect()->route('messaging.index')
            ->with('success', 'Has bloqueado a '.$other->shortName().'.');
    }

    private function notify(Conversation $conversation, Message $message): void
    {
        $sender = auth()->user();
        $recipient = $conversation->getOtherUser($sender->id);

        if ($recipient === null || $sender->isBlockedWith($recipient)) {
            return;
        }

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
