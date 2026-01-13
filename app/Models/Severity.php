<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Severity extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'color',
        'sort_order',
    ];

    /**
     * Relasi ke Task: Satu tingkat severity bisa dimiliki oleh banyak task.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
