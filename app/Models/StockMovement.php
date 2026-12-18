<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StockMovement extends Model { protected $fillable=['product_id','movement_type','quantity_change','quantity_before','quantity_after','reference_type','reference_id','user_id','notes']; protected $casts=['quantity_change'=>'decimal:3','quantity_before'=>'decimal:3','quantity_after'=>'decimal:3']; public function product(){return $this->belongsTo(Product::class);} }
