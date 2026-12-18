<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AppState extends Model
{
    protected $fillable = ['state_key', 'state_value', 'updated_by'];
    protected $casts = ['state_value' => 'array'];
}
