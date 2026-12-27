<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'code',
        'logo',
        'is_active',
        'description',
    ];

    // A brand can have many products
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
