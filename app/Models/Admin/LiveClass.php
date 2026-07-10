<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class LiveClass extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'title',
        'start_time',
        'duration',
        'max_seats',
    ];

    /**
     * Get the attributes that should be cast.
     * 
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
        ];
    }
}