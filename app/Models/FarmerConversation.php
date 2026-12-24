<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The private thread between one farmer and the agriculture office of one LGU.
 * The numeric municipality_id is the office party and governs staff access.
 */
class FarmerConversation extends Model
{
    public const SENDER_FARMER = 'farmer';

    public const SENDER_STAFF = 'staff';

    // Read markers and last-message fields are written only by FarmerMessaging.
    protected $fillable = ['farmer_id', 'municipality_id'];

    protected function casts(): array
    {
        return [
            'farmer_id' => 'integer', 'municipality_id' => 'integer', 'last_message_id' => 'integer',
            'farmer_read_message_id' => 'integer', 'staff_read_message_id' => 'integer', 'announcements_read_id' => 'integer',
            'last_message_at' => 'datetime',
        ];
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(FarmerMessage::class);
    }

    /** The office has not yet opened the farmer's latest message. */
    public function unreadForStaff(): bool
    {
        return $this->last_sender === self::SENDER_FARMER && (int) $this->last_message_id > (int) $this->staff_read_message_id;
    }
}
