<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'member_number',
        'name',
        'email',
        'password',
        'birthdate',
        'is_admin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'member_number' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birthdate' => 'date',
            'is_admin' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class)->whereIn('status', ['active', 'cancelled'])->latest();
    }

    public function hasActiveSubscription()
    {
        if ($this->isAdmin()) {
            return true;
        }

        $sub = $this->subscription;
        return $sub && $sub->status === 'active';
    }

    public function getFormattedMemberNumberAttribute(): ?string
    {
        $number = $this->member_number ?? $this->subscription?->member_number;
        if (!$number) {
            return null;
        }

        return str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}
