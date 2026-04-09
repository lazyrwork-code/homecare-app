<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    protected $fillable = [
        'method',
        'url',
        'ip',
        'user_id',
        'headers',
        'request_body',
        'response_body',
        'status_code',
        'response_time_ms',
    ];

    protected $casts = [
        'headers'       => 'array',
        'request_body'  => 'array',
        'response_body' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}