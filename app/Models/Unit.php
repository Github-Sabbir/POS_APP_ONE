<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'name',
        'short_name',
        'code',
        'precision',
        'description',
        'is_active',
    ];

    // A unit can be used by many products
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
