<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QueueDemoRun extends Model
{
    protected $guarded = [];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
