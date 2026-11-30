<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CommandApiController extends Controller
{
    public function fetch(Request $request)
    {
        // 1. 簡易 API KEY チェック（TempApiController と統一）
        $apiKey = $request->header('X-API-KEY') ?? $request->input('api_key');
        if ($apiKey !== env('RASPI_API_KEY')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized: Invalid API Key'
            ], 401);
        }

        // 2. パラメータバリデーション
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|integer|exists:device,device_id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $deviceId = $request->input('device_id');

        // 3. 安全策：10秒以上経過した未実行コマンドを expired に更新
        // （get_temp にも適用して問題なければこのまま、start_engine のみに絞る場合は where('command', 'start_engine') を追加）
        Command::where('device_id', $deviceId)
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subSeconds(10))
            ->update(['status' => 'expired']);

        // 4. トランザクション内で最も古い pending レコードを1件取得し、即座に executed へ更新
        $targetCommand = DB::transaction(function () use ($deviceId) {
            $cmd = Command::where('device_id', $deviceId)
                ->where('status', 'pending')
                ->orderBy('command_id', 'asc')
                ->lockForUpdate()
                ->first();

            if ($cmd) {
                $cmd->status = 'executed';
                $cmd->executed_at = now();
                $cmd->save();
            }

            return $cmd;
        });

        // 5. レスポンス返却
        if ($targetCommand) {
            return response()->json([
                'has_command' => true,
                'command'     => $targetCommand->command,
            ]);
        }

        return response()->json([
            'has_command' => false,
            'command'     => null,
        ]);
    }
}