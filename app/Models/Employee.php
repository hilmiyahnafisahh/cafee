<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    protected $fillable = ['user_id', 'position', 'shift_start', 'shift_end', 'base_salary', 'joined_at'];

    protected function casts(): array
    {
        return ['joined_at' => 'date', 'base_salary' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
