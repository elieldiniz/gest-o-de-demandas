<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $fillable = [
        'name', 'slug', 'color_bg', 'color_fg', 'color_dot',
        'is_open', 'is_pending', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'is_pending' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
