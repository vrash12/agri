<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One text message in a farmer ↔ office conversation. Bodies are private and never audited. */
class FarmerMessage extends Model
{
    // Sender and author are set by FarmerMessaging from the authenticated party, never from input.
    protected $fillable = ['body'];

    protected function casts(): array
    {
        return ['farmer_conversation_id' => 'integer', 'sender_user_id' => 'integer'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(FarmerConversation::class, 'farmer_conversation_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function fromFarmer(): bool
    {
        return $this->sender === FarmerConversation::SENDER_FARMER;
    }
}
