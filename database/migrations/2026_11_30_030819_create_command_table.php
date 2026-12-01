<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('command', function (Blueprint $table) {
            $table->id('command_id')->comment('内部ID');
            $table->integer('device_id')->comment('デバイスID');
            $table->integer('user_id')->comment('ユーザーID(操作)');
            $table->string('command', 50)->comment('コマンド');
            $table->string('status', 20)->default('pending')->comment('ステータス');
            $table->timestamp('created_at')->useCurrent()->comment('作成日時');
            $table->timestamp('executed_at')->nullable()->comment('ラズパイget日時');

            // 検索高速化用インデックス（device_id と status で頻繁に検索するため）
            $table->index(['device_id', 'status'], 'idx_device_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('command');
    }
};