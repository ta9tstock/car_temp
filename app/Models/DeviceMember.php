<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceMember extends Model
{
    protected $table = 'device_members';
    protected $primaryKey = 'member_id';

    protected $fillable = [
        'device_id',
        'user_id',
        'is_notify',
        'notify_target',
        'notify_high',
        'notify_low',
        'notify_start_time',
        'notify_end_time',
        'cooldown_minutes',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_notify'        => 'boolean',
            'notify_high'      => 'boolean',
            'notify_low'       => 'boolean',
            'cooldown_minutes' => 'integer',
            'last_notified_at' => 'datetime',
        ];
    }

    // デバイス情報とのリレーション
    public function device()
    {
        return $this->belongsTo(Device::class, 'device_id', 'device_id');
    }

    // ユーザー情報とのリレーション（通知判定時に便利なので追加推奨）
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}