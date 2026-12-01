<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $table = 'device';          // テーブル名が単数形のため明示
    protected $primaryKey = 'device_id';  // 主キー指定
    protected $fillable = ['device_name'];
}