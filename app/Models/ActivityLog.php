<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id', 'user_name', 'user_role', 'action', 'module',
        'record_type', 'record_id', 'ip_address', 'user_agent', 'result', 'details',
    ];

    protected $casts = ['details' => 'array'];

    public function user() { return $this->belongsTo(User::class); }
}
