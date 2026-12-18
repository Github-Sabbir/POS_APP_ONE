<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProductCategory extends Model { protected $fillable=['name','parent_id','description','is_active']; public function products(){return $this->hasMany(Product::class,'category_id');} }
