<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Merch extends Model
{
    protected $fillable = [
        'title',
        'description',
        'price',
        'image_path',
        'is_active',
        'is_sold_out',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_sold_out' => 'boolean',
    ];
}
