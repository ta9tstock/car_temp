<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TempApiController;
use App\Http\Controllers\PageController;
use App\Http\Middleware\CheckAuth;
use App\Http\Controllers\CommandApiController;

// ----------------------------------------------
// 未ログインアクセス可能画面
// ----------------------------------------------

// トップページ（ログイン状態に応じて自動振り分け）
Route::get('/', function () {
    if (\Illuminate\Support\Facades\Auth::check()) {
        return to_route('dselection');
    }
    return to_route('login');
})->name('home');

// テスト用サブページ
Route::get('/test', function () {
    return view('test');
})->name('test');

// ゲスト向け画面
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::post('/login', [PageController::class, 'authenticate']);
Route::get('/create-account', [PageController::class, 'createAccount'])->name('create.account');
Route::post('/register', [PageController::class, 'register'])->name('register');

// ログアウト処理
Route::post('/logout', [PageController::class, 'logout'])->name('logout');

// ログイン必須画面
Route::middleware([CheckAuth::class])->group(function () {

    // デバイス選択 (POST: look_device)
    Route::post('/select-device', [PageController::class, 'selectDevice'])->name('select.device');

    Route::get('/dselection', [PageController::class, 'dselection'])->name('dselection');
    Route::get('/dtop', [PageController::class, 'dtop'])->name('dtop');
    Route::get('/dprediction', [PageController::class, 'dprediction'])->name('dprediction');

    // 快適温度設定 CRUD ルート
    Route::get('/dsetting', [PageController::class, 'dsetting'])->name('dsetting');
    Route::post('/temp-settings', [PageController::class, 'storeTempSetting'])->name('temp_settings.store');
    Route::put('/temp-settings/{id}', [PageController::class, 'updateTempSetting'])->name('temp_settings.update');
    Route::delete('/temp-settings/{id}', [PageController::class, 'destroyTempSetting'])->name('temp_settings.destroy');

    // ラズパイ操作コマンド登録
    // ラズパイ操作コマンド登録・状態確認
    Route::post('/dtop/command', [PageController::class, 'sendCommand'])->name('dtop.command');
    Route::get('/dtop/command-status', [PageController::class, 'checkCommandStatus'])->name('dtop.command.status');

    // ユーザー設定画面（名前変更・全体通知・Push購読管理）
    Route::get('/user-setting', [PageController::class, 'userSetting'])->name('user.setting');
    Route::post('/user-setting', [PageController::class, 'updateUserSetting'])->name('user.setting.update');

    // Web Push 購読情報の登録・解除 API（ブラウザJSから呼び出し）
    Route::post('/push/subscribe', [PageController::class, 'subscribePush'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PageController::class, 'unsubscribePush'])->name('push.unsubscribe');

    // 車ごとの詳細通知設定画面（レベル2・3）
    Route::get('/devices/{deviceId}/notify-setting', [PageController::class, 'deviceNotifySetting'])->name('device.notify.setting');
    Route::post('/devices/{deviceId}/notify-setting', [PageController::class, 'updateDeviceNotifySetting'])->name('device.notify.update');
});

// ラズパイデータ受信用 API エンドポイント
Route::post('/api/temp', [TempApiController::class, 'store'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::get('/api/command', [CommandApiController::class, 'fetch']);