<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasProjectExtras;

class Message extends Model
{
    use BelongsToTenant, SoftDeletes, HasProjectExtras;

    protected $fillable = ['tenant_id', 'conversation_id', 'sender_id', 'reply_to_id', 'kind', 'body', 'mentions', 'pinned', 'ticket_id', 'edited_at'];

    protected function casts(): array
    {
        return ['mentions' => 'array', 'pinned' => 'boolean', 'edited_at' => 'datetime'];
    }

    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
    public function sender(): BelongsTo { return $this->belongsTo(ProjectMember::class); }
    public function replyTo(): BelongsTo { return $this->belongsTo(Message::class, 'reply_to_id'); }
    public function ticket(): BelongsTo { return $this->belongsTo(Ticket::class); }
}
