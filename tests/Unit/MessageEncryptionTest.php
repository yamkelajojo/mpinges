<?php

use App\Services\MessageEncryption;

test('message encryption round-trips and uses a fresh iv', function () {
    $service = app(MessageEncryption::class);

    $first = $service->encrypt('same plaintext');
    $second = $service->encrypt('same plaintext');

    expect($first['iv'])->not->toBe($second['iv']);
    expect($first['ciphertext'])->not->toBe($second['ciphertext']);
    expect($service->decrypt($first['ciphertext'], $first['iv']))->toBe('same plaintext');
});
