<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model
{
    protected $fillable = ['name','description','sku','barcode','category_id','brand_id','unit_id','purchase_price','selling_price','wholesale_price','tax_rate','discount_rate','quantity','min_stock','max_stock','expiry_date','image_path','is_active'];
    protected $casts = ['purchase_price'=>'decimal:2','selling_price'=>'decimal:2','wholesale_price'=>'decimal:2','quantity'=>'decimal:3','min_stock'=>'decimal:3','max_stock'=>'decimal:3','is_active'=>'boolean','expiry_date'=>'date'];
    public function category(){return $this->belongsTo(ProductCategory::class,'category_id');}
    public function stockMovements(){return $this->hasMany(StockMovement::class);}
    public function barcodes(){return $this->hasMany(ProductBarcode::class);}
}
