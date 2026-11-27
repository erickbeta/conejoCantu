<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    public const STARTING_MEMBER_NUMBER = 6;
    public const RESERVED_MEMBER_NUMBERS = [8, 88];

    protected $fillable = [
        'member_number',
        'user_id',
        'payer_email',
        'mercadopago_id',
        'claim_token',
        'plan_name',
        'amount',
        'status',
        'expires_at',
    ];

    protected $casts = [
        'member_number' => 'integer',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Subscription $subscription) {
            if ($subscription->status === 'active' && empty($subscription->member_number)) {
                $existingUserNumber = null;
                if ($subscription->user_id) {
                    $existingUserNumber = User::where('id', $subscription->user_id)->value('member_number');
                }

                $subscription->member_number = $existingUserNumber ?: self::nextAvailableMemberNumber();
            }
        });

        static::saved(function (Subscription $subscription) {
            if ($subscription->status === 'active' && $subscription->user_id && $subscription->member_number) {
                User::where('id', $subscription->user_id)
                    ->whereNull('member_number')
                    ->update(['member_number' => $subscription->member_number]);
            }
        });
    }

    /**
     * Calcula el siguiente número de socio consecutivo de 1 en 1 a partir del #0006,
     * respetando #0008, #0088 y todos los números que ya estén asignados.
     */
    public static function nextAvailableMemberNumber(): int
    {
        $assignedInSubs = self::whereNotNull('member_number')
            ->pluck('member_number')
            ->map(fn ($n) => (int) $n)
            ->all();

        $assignedInUsers = User::whereNotNull('member_number')
            ->pluck('member_number')
            ->map(fn ($n) => (int) $n)
            ->all();

        $taken = array_unique(array_merge(
            self::RESERVED_MEMBER_NUMBERS,
            $assignedInSubs,
            $assignedInUsers
        ));

        $candidate = self::STARTING_MEMBER_NUMBER;
        while (in_array($candidate, $taken, true)) {
            $candidate++;
        }

        return $candidate;
    }

    /**
     * Devuelve el número de socio formateado a 4 dígitos (ej. 0006, 0007, 0009...).
     */
    public function getFormattedMemberNumberAttribute(): ?string
    {
        if (!$this->member_number) {
            return null;
        }

        return str_pad((string) $this->member_number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the user that owns the subscription.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
