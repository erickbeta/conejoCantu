<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionMedia extends Model
{
    use HasFactory;

    protected $table = 'subscription_media';

    protected $fillable = [
        'title',
        'description',
        'media_type',
        'file_path',
        'thumbnail_path',
        'external_url',
        'allowed_plans',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'allowed_plans' => 'array',
        'is_active' => 'boolean',
    ];

    public const PLANS = [
        'Club Oro' => 'Club Oro',
        'Club Titanio' => 'Club Titanio',
        'Club Elite' => 'Club Elite',
        'Club Diamante' => 'Aportación Mensual (Club Diamante)',
        'Club Apex' => 'Aportación Única',
    ];

    /**
     * Check if this media item is accessible for a given plan_name.
     */
    public function isVisibleForPlan(?string $planName, bool $isAdmin = false): bool
    {
        if ($isAdmin) {
            return true;
        }

        if (!$planName) {
            return false;
        }

        $plans = $this->allowed_plans;
        if (empty($plans)) {
            return true; // Visible para todas las suscripciones activas
        }

        return in_array($planName, $plans, true);
    }

    /**
     * Return an embeddable YouTube URL if external_url is a YouTube link.
     */
    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        if (!$this->external_url) {
            return null;
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $this->external_url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }

        return null;
    }
}
