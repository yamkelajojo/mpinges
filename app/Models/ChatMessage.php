<?php

namespace App\Models;

use App\Services\MessageEncryption;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'sender_id', 'ciphertext', 'iv',
        // Virtual attribute: the mutator below turns it into ciphertext + iv.
        'body',
    ];

    /**
     * Store the plaintext encrypted at rest (AES-256-GCM via MessageEncryption).
     * The DB only ever holds ciphertext + iv, never the plaintext (D7/D19).
     */
    public function setBodyAttribute(string $plaintext): void
    {
        $encrypted = app(MessageEncryption::class)->encrypt($plaintext);
        $this->attributes['ciphertext'] = $encrypted['ciphertext'];
        $this->attributes['iv'] = $encrypted['iv'];
    }

    public function getBodyAttribute(): string
    {
        return app(MessageEncryption::class)->decrypt($this->ciphertext, $this->iv);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
