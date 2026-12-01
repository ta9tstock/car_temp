<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Models\Temp;
use App\Models\Device;
use App\Models\DeviceMember;
use App\Models\TempSetting;
use App\Notifications\TempAlertNotification;
use Carbon\Carbon;

class TempApiController extends Controller
{
    public function store(Request $request)
    {
        // 1. 簡易 API KEY チェック
        $apiKey = $request->header('X-API-KEY') ?? $request->input('api_key');
        if ($apiKey !== env('RASPI_API_KEY')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized: Invalid API Key'
            ], 401);
        }

        // 2. 入力バリデーション
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|integer|exists:device,device_id',
            'in_temp'   => 'required|numeric|between:-99.9,99.9',
            'out_temp'  => 'nullable|numeric|between:-99.9,99.9',
            'humidity'  => 'nullable|numeric|between:0,100',
            'solar'     => 'nullable|integer',
            'get_time'  => 'nullable|date',
            'send_time' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        // 3. データベースへ保存
        $temp = Temp::create([
            'device_id' => $request->device_id,
            'in_temp'   => $request->in_temp,
            'out_temp'  => $request->out_temp,
            'humidity'  => $request->humidity,
            'solar'     => $request->solar,
            'get_time'  => $request->get_time,
            'send_time' => $request->send_time,
        ]);

        // 4. Web Push 通知判定と送信処理
        $notifiedCount = $this->checkAndSendPushNotifications((int) $request->device_id, (float) $request->in_temp);

        return response()->json([
            'status'         => 'success',
            'message'        => 'Data recorded successfully',
            'notified_users' => $notifiedCount,
            'data'           => $temp
        ], 201);
    }

    /**
     * 3レベルの通知条件を判定して該当ユーザーへ Web Push を送信
     */
    protected function checkAndSendPushNotifications(int $deviceId, float $currentTemp): int
    {
        // 該当デバイスに所属する全メンバー情報を取得
        $members = DeviceMember::with('user')
            ->where('device_id', $deviceId)
            ->get();

        if ($members->isEmpty()) {
            return 0;
        }

        // 所属メンバー全員分の快適温度設定（user_id => TempSetting）を取得
        $userIds = $members->pluck('user_id');
        $tempSettings = TempSetting::whereIn('user_id', $userIds)
            ->get()
            ->keyBy('user_id');

        $device = Device::find($deviceId);
        $deviceName = $device->device_name ?? "車両(ID:{$deviceId})";
        $now = Carbon::now();
        $sentCount = 0;

        foreach ($members as $member) {
            $user = $member->user;
            if (!$user) {
                continue;
            }

            // 【レベル1】アカウント全体の通知マスタースイッチ
            if (!$user->is_global_notify) {
                continue;
            }

            // 【レベル2】この車両（デバイス）個別の通知スイッチ
            if (!$member->is_notify) {
                continue;
            }

            // 【レベル3-①】受け取り時間帯チェック（日をまたぐ設定にも対応）
            if (!$this->isWithinTimeWindow($now, $member->notify_start_time, $member->notify_end_time)) {
                continue;
            }

            // 【レベル3-②】クールダウン時間チェック（最後の通知から指定分数経過しているか）
            if ($member->last_notified_at !== null) {
                $nextAllowedTime = $member->last_notified_at->copy()->addMinutes($member->cooldown_minutes);
                if ($now->lt($nextAllowedTime)) {
                    continue;
                }
            }

            // 【レベル3-③】対象メンバー（all: 全員 / self: 自分のみ）の温度超過チェック
            $targetMembers = ($member->notify_target === 'self')
                ? collect([$member])
                : $members;

            $alerts = [];
            foreach ($targetMembers as $target) {
                $setting = $tempSettings->get($target->user_id);
                if (!$setting) {
                    continue;
                }

                $targetName = $target->user ? $target->user->user_name : 'メンバー';

                // 高温超過判定
                if ($member->notify_high && $setting->MAX_temp !== null && $currentTemp > (float) $setting->MAX_temp) {
                    $alerts[] = "{$targetName}さんの上限({$setting->MAX_temp}℃)超過";
                }
                // 低温超過判定
                elseif ($member->notify_low && $setting->MIN_temp !== null && $currentTemp < (float) $setting->MIN_temp) {
                    $alerts[] = "{$targetName}さんの下限({$setting->MIN_temp}℃)未満";
                }
            }

            // 超過条件に1つも該当しなければスキップ
            if (empty($alerts)) {
                continue;
            }

            // 通知文面の組み立てと Web Push 送信
            $title = "⚠️ {$deviceName} 温度アラート（現在 {$currentTemp}℃）";
            $body  = implode(' / ', $alerts);

            try {
                $user->notify(new TempAlertNotification($title, $body, '/dtop'));

                // 最終通知日時を更新（クールダウン開始）
                $member->last_notified_at = $now;
                $member->save();
                $sentCount++;
            } catch (\Throwable $e) {
                Log::error("WebPush送信エラー (user_id: {$user->user_id}): " . $e->getMessage());
            }
        }

        return $sentCount;
    }

    /**
     * 現在時刻が開始時刻〜終了時刻の範囲内か判定（22:00〜06:00 のような日またぎも対応）
     */
    protected function isWithinTimeWindow(Carbon $now, string $startTime, string $endTime): bool
    {
        $current = $now->format('H:i:s');

        if ($startTime <= $endTime) {
            return $current >= $startTime && $current <= $endTime;
        } else {
            // 日をまたぐ場合（例：22:00:00 〜 06:00:00）
            return $current >= $startTime || $current <= $endTime;
        }
    }
}