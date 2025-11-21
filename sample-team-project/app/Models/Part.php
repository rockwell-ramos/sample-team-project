<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Part extends Model
{
    use HasFactory;

    protected $fillable = [
        'active',
        'type',
        'manufacturer',
        'model_number',
        'part_price',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_part_prices')
            ->withPivot('multiplier', 'static_price', 'price')
            ->withTimestamps();
    }

    public function teamPrices()
    {
        return $this->hasMany(TeamPartPrice::class);
    }
}
