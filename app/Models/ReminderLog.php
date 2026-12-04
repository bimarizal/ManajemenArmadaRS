<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ReminderLog extends Model
{
    protected $fillable = [
        'remindable_type',
        'remindable_id',
        'channel',
        'reminder_key',
        'reminder_date',
        'user_id',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'reminder_date' => 'date',
            'meta' => 'array',
        ];
    }

    public function remindable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cek apakah pengingat dengan kunci tertentu sudah pernah dikirim
     * ke penerima tertentu (atau ke siapa pun bila $userId null).
     */
    public static function alreadySent(
        string $remindableType,
        int $remindableId,
        string $reminderKey,
        string $channel = 'database',
        ?int $userId = null
    ): bool {
        return static::query()
            ->where('remindable_type', $remindableType)
            ->where('remindable_id', $remindableId)
            ->where('reminder_key', $reminderKey)
            ->where('channel', $channel)
            ->whereDate('reminder_date', today())
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->exists();
    }
}
