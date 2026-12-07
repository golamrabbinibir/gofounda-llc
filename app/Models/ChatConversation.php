<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class ChatConversation extends Model
{
    protected $guarded = [];

    protected function casts(): array { return ['last_message_at' => 'datetime']; }

    public function user() { return $this->belongsTo(User::class); }
    public function messages() { return $this->hasMany(ChatMessage::class, 'conversation_id')->orderBy('id'); }

    public function displayName(): string { return $this->user?->name ?? $this->guest_name ?? 'Guest'; }
    public function displayEmail(): ?string { return $this->user?->email ?? $this->guest_email; }
}
