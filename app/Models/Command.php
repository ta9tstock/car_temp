<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Command extends Model
{
    protected $table = 'command';
    protected $primaryKey = 'command_id';
    public $timestamps = false;

    protected $fillable = [
        'device_id',
        'user_id',
        'command',
        'status',
        'created_at',
        'executed_at',
    ];

    protected $casts = [
        'created_at'  => 'datetime',
        'executed_at' => 'datetime',
    ];
}