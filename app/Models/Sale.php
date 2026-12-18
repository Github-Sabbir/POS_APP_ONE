<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Sale extends Model { protected $fillable=['invoice_number','idempotency_key','customer_id','user_id','subtotal','discount_total','tax_total','grand_total','paid_total','payment_status','status','notes']; protected $casts=['subtotal'=>'decimal:2','discount_total'=>'decimal:2','tax_total'=>'decimal:2','grand_total'=>'decimal:2','paid_total'=>'decimal:2']; public function customer(){return $this->belongsTo(Customer::class); } public function items(){return $this->hasMany(SaleItem::class);} public function payments(){return $this->hasMany(SalePayment::class);} }
