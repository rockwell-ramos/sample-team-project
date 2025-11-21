<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeamPartPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'part_id',
        'price',
        'multiplier',
        'static_price',
    ];

    public function part()
    {
        return $this->belongsTo(Part::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function calculatePrice($listPrice)
    {
        if ($this->multiplier !== null) {
            return round($listPrice * $this->multiplier, 2);
        }

        if ($this->static_price !== null) {
            return $this->static_price;
        }

        return null;
    }
}
