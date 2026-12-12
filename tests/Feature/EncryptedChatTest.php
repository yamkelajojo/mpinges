<?php

use App\Models\ChatMessage;

/*
|--------------------------------------------------------------------------
| Encrypted chat (D7, D19) — messages encrypted at rest (AES-256-GCM).
|--------------------------------------------------------------------------
*/

test('a chat message body is encrypted at rest, not plaintext', function () {
    $plain = 'Hello seller, where is my order?';

    $message = ChatMessage::factory()->create(['body' => $plain]);

    expect($message->ciphertext)->not->toBe($plain);
    expect($message->iv)->not->toBeEmpty();

    // Accessor decrypts back to the original.
    expect($message->body)->toBe($plain);
});

test('the raw database row never stores the plaintext', function () {
    $plain = 'secret negotiation detail';

    $message = ChatMessage::factory()->create(['body' => $plain]);
    $raw = \Illuminate\Support\Facades\DB::table('chat_messages')->where('id', $message->id)->first();

    expect($raw->ciphertext)->not->toContain($plain);
});
