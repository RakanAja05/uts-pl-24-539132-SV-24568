<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plant extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'species', 'watering_interval_days', 'notes'];

    public function waterings(): HasMany
    {
        return $this->hasMany(WateringLog::class);
    }
}
