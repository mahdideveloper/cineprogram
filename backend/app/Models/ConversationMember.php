<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationMember extends Model
{
    protected $fillable = ['conversation_id', 'member_id', 'is_admin', 'muted_until', 'last_read_message_id'];

    protected function casts(): array
    {
        return ['is_admin' => 'boolean', 'muted_until' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class);
    }
}
