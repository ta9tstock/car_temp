<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\DeviceMember;
use App\Models\TempSetting;
use App\Models\Temp;
use App\Models\Command;

class PageController extends Controller
{
    // ==================================================
    // 1. 認証・アカウント管理アクション
    // ==================================================

    /**
     * ログイン画面の表示
     */
    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('dselection');
        }

        return view('pages.login');
    }

    /**
     * ログイン処理を実行
     */
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'user_email'    => ['required', 'string'],
            'user_password' => ['required', 'string'],
        ]);

        $authData = [
            'user_email' => $credentials['user_email'],
            'password'   => $credentials['user_password'],
        ];

        if (Auth::attempt($authData)) {
            $request->session()->regenerate();
            return redirect()->intended(route('dselection'));
        }

        return back()->withErrors([
            'user_email' => 'ユーザーID/メールアドレスまたはパスワードが正しくありません。',
        ])->onlyInput('user_email');
    }

    /**
     * アカウント作成画面の表示
     */
    public function createAccount()
    {
        return view('pages.create_account');
    }

    /**
     * アカウント登録処理を実行
     */
    public function register(Request $request)
    {
        $request->validate([
            'user_name'     => ['required', 'string', 'max:255'],
            'user_email'    => ['required', 'string', 'max:255', 'unique:users,user_email'],
            'user_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'user_name'     => $request->user_name,
            'user_email'    => $request->user_email,
            'user_password' => $request->user_password,
        ]);

        Auth::login($user);

        return redirect()->route('dselection');
    }

    /**
     * ログアウト処理
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // ==================================================
    // 2. デバイス選択・設定管理アクション
    // ==================================================

    /**
     * 選択中デバイスの保持 (POST: look_device)
     */
    public function selectDevice(Request $request)
    {
        $request->validate([
            'look_device' => ['required', 'integer'],
        ]);

        // ログインユーザーがこのデバイスに所属しているかチェック
    $isMember = DeviceMember::where('device_id', $request->look_device)
        ->where('user_id', Auth::id())
        ->exists();

    if (!$isMember) {
        return back()->withErrors([
            'look_device' => '選択されたデバイスへのアクセス権限がありません。',
        ]);
    }

        // セッションに選択中のデバイスIDを保存
        session(['look_device' => $request->look_device]);

        // 遷移先を dtop (デバイスTOP画面) に変更
        return redirect()->route('dtop');
    }

    /**
     * 設定画面の表示（選択中デバイスのメンバー温度設定一覧）
     */
    public function dsetting()
    {
        $deviceId = session('look_device');

        // デバイス未選択の場合は選択画面へリダイレクト
        if (!$deviceId) {
            return redirect()->route('dselection')->withErrors([
                'look_device' => 'デバイスを選択してください。',
            ]);
        }

        // デバイスに所属するユーザーID一覧を取得
        $userIds = DeviceMember::where('device_id', $deviceId)->pluck('user_id');

        // 所属メンバー全員の温度設定を取得
        $tempSettings = TempSetting::with('user')
            ->whereIn('user_id', $userIds)
            ->get();

        // フォーム選択用メンバー一覧
        $members = User::whereIn('user_id', $userIds)->get();

        return view('pages.dsetting', compact('deviceId', 'tempSettings', 'members'));
    }

    /**
     * 快適温度設定の新規作成
     */
    public function storeTempSetting(Request $request)
    {
        $request->validate([
            'user_id'  => ['required', 'exists:users,user_id'],
            'MAX_temp' => ['required', 'integer', 'gte:MIN_temp'],
            'MIN_temp' => ['required', 'integer'],
        ]);

        TempSetting::create([
            'user_id'  => $request->user_id,
            'MAX_temp' => $request->MAX_temp,
            'MIN_temp' => $request->MIN_temp,
        ]);

        return back();
    }

    /**
     * 快適温度設定の更新
     */
    public function updateTempSetting(Request $request, $id)
    {
        $request->validate([
            'MAX_temp' => ['required', 'integer', 'gte:MIN_temp'],
            'MIN_temp' => ['required', 'integer'],
        ]);

        $setting = TempSetting::findOrFail($id);
        $setting->update([
            'MAX_temp' => $request->MAX_temp,
            'MIN_temp' => $request->MIN_temp,
        ]);

        return back();
    }

    /**
     * 快適温度設定の削除
     */
    public function destroyTempSetting($id)
    {
        $setting = TempSetting::findOrFail($id);
        $setting->delete();

        return back();
    }

    // ==================================================
    // 3. その他画面表示アクション
    // ==================================================

    public function dselection()
    {
        // ログイン中のユーザーが所属するデバイス一覧を取得（deviceテーブルの情報も一緒に取得）
    $memberDevices = DeviceMember::with('device')
        ->where('user_id', Auth::id())
        ->get();
        return view('pages.dselection', compact('memberDevices'));
    }

    public function dtop()
    {
        $deviceId = session('look_device');

        // デバイス未選択の場合はデバイス選択画面へリダイレクト
        if (!$deviceId) {
            return redirect()->route('dselection')->withErrors([
                'look_device' => 'デバイスを選択してください。',
            ]);
        }

        // 選択中デバイスの最新温度データを1件取得
        $latestTemp = Temp::where('device_id', $deviceId)
            ->orderBy('created_time', 'desc')
            ->first();

        return view('pages.dtop', compact('deviceId', 'latestTemp'));
    }

    public function dprediction()
    {
        return view('pages.dprediction');
    }

    /**
     * ラズパイへのコマンド送信予約 (POST: send_command)
     */
    public function sendCommand(Request $request)
    {
        $deviceId = session('look_device');

        if (!$deviceId) {
            return response()->json(['status' => 'error', 'message' => 'デバイスが選択されていません。'], 400);
        }

        $request->validate([
            'command' => ['required', 'string', 'in:get_temp,start_engine'],
        ]);

        $isMember = DeviceMember::where('device_id', $deviceId)
            ->where('user_id', Auth::id())
            ->exists();

        if (!$isMember) {
            return response()->json(['status' => 'error', 'message' => '操作権限がありません。'], 403);
        }

        // すでに実行待ち(pending)のコマンドがある場合は二重登録を防止
        $hasPending = Command::where('device_id', $deviceId)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subSeconds(10))
            ->exists();

        if ($hasPending) {
            return response()->json(['status' => 'error', 'message' => '現在別のコマンドを実行中です。'], 409);
        }

        // 送信直前の最新温度データの作成日時を記録しておく
        $latestTemp = Temp::where('device_id', $deviceId)
            ->orderBy('created_time', 'desc')
            ->first();
        $lastTempTime = $latestTemp ? $latestTemp->created_time : null;

        // command テーブルへ INSERT
        $cmd = Command::create([
            'device_id'  => $deviceId,
            'user_id'    => Auth::id(),
            'command'    => $request->command,
            'status'     => 'pending',
            'created_at' => now(),
        ]);

        return response()->json([
            'status'         => 'success',
            'command_id'     => $cmd->command_id,
            'last_temp_time' => $lastTempTime,
        ]);
    }

    /**
     * コマンドの実行状態と最新温度の反映確認 (GET /dtop/command-status)
     */
    public function checkCommandStatus(Request $request)
    {
        $deviceId = session('look_device');
        $commandId = $request->query('command_id');
        $lastTempTime = $request->query('last_temp_time');

        $cmd = Command::where('device_id', $deviceId)
            ->where('command_id', $commandId)
            ->first();

        if (!$cmd) {
            return response()->json(['state' => 'error', 'message' => 'コマンドが見つかりません。'], 404);
        }

        // サーバー側でも10秒以上経過していたら期限切れにする
        if ($cmd->status === 'pending' && $cmd->created_at < now()->subSeconds(10)) {
            $cmd->status = 'expired';
            $cmd->save();
        }

        if ($cmd->status === 'expired') {
            return response()->json(['state' => 'timeout']);
        }

        // ラズパイがコマンドを受け取った(executed)後、新しい温度データが到着したか確認
        if ($cmd->status === 'executed') {
            $latestTemp = Temp::where('device_id', $deviceId)
                ->orderBy('created_time', 'desc')
                ->first();

            // 送信前より新しいデータが登録されていれば完了とみなす
            if ($latestTemp && $latestTemp->created_time != $lastTempTime) {
                return response()->json([
                    'state' => 'completed',
                    'temp'  => [
                        'in_temp'      => $latestTemp->in_temp,
                        'out_temp'     => $latestTemp->out_temp ?? '-',
                        'humidity'     => $latestTemp->humidity ?? '-',
                        'created_time' => $latestTemp->created_time,
                    ]
                ]);
            }
        }

        return response()->json(['state' => 'waiting']);
    }
}