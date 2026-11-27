<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WateringLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_id',
        'user_id',
        'watered_on',
        'amount_ml',
        'notes',
    ];

    protected $casts = [
        'plant_id' => 'integer',
        'user_id' => 'integer',
        'amount_ml' => 'integer',
    ];

    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
