<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name','phone','email','address','credit_limit','opening_balance'];
    protected $casts = ['credit_limit'=>'decimal:2','opening_balance'=>'decimal:2'];
    public function sales() { return $this->hasMany(Sale::class); }
}
