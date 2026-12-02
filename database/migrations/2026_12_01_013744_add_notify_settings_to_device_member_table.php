<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_members', function (Blueprint $table) {
            $table->boolean('is_notify')->default(true)->comment('デバイスごとの通知ON/OFF');
            $table->string('notify_target', 20)->default('all')->comment('通知対象(all:全員 / self:自分のみ)');
            $table->boolean('notify_high')->default(true)->comment('高温アラートON/OFF');
            $table->boolean('notify_low')->default(true)->comment('低温アラートON/OFF');
            $table->time('notify_start_time')->default('00:00:00')->comment('通知開始時刻');
            $table->time('notify_end_time')->default('23:59:59')->comment('通知終了時刻');
            $table->integer('cooldown_minutes')->default(60)->comment('再通知間隔(分)');
            $table->timestamp('last_notified_at')->nullable()->comment('最終通知送信日時');
        });
    }

    public function down(): void
    {
        Schema::table('device_members', function (Blueprint $table) {
            $table->dropColumn([
                'is_notify',
                'notify_target',
                'notify_high',
                'notify_low',
                'notify_start_time',
                'notify_end_time',
                'cooldown_minutes',
                'last_notified_at',
            ]);
        });
    }
};