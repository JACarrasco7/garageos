<?php

use App\Models\User;
use App\Modules\Messaging\Models\Conversation;
use App\Modules\Messaging\Models\Message;
use App\Notifications\NewMessageNotification;

test('el aviso de mensaje nuevo usa el nombre corto del remitente', function () {
    $sender = User::factory()->create(['name' => 'Javi Prueba']);
    $recipient = User::factory()->create();

    $conversation = Conversation::create([
        'buyer_id' => $sender->id,
        'seller_id' => $recipient->id,
        'subject' => 'Hola',
        'status' => 'active',
        'last_message_at' => now(),
    ]);
    $message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $sender->id,
        'content' => '¿Sigue disponible?',
    ]);

    $notification = new NewMessageNotification($message->load('sender'));

    expect($notification->toFcm($recipient)['title'])->toBe('Nuevo mensaje de Javi')
        ->and($notification->toArray($recipient)['sender'])->toBe('Javi');
});
