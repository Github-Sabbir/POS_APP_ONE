<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SalePayment extends Model { protected $fillable=['sale_id','payment_method_id','method_name','amount','reference','status','idempotency_key']; protected $casts=['amount'=>'decimal:2']; }
