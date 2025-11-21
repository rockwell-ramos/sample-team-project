<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function partPrices()
    {
        return $this->hasMany(TeamPartPrice::class);
    }

    public function parts()
    {
        return $this->belongsToMany(Part::class, 'team_part_prices')
            ->withPivot('multiplier', 'static_price', 'price')
            ->withTimestamps();
    }
}
