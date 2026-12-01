<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ユーザー設定</title>
    <style>
        body { font-family: sans-serif; max-width: 650px; margin: 20px auto; padding: 0 15px; color: #333; }
        .card { border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin-bottom: 20px; background: #fff; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input[type="text"] { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 10px; border-radius: 6px; margin-bottom: 15px; }
        .device-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #eee; }
        .badge-on { background: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 12px; font-size: 12px; }
        .badge-off { background: #f3f4f6; color: #6b7280; padding: 2px 8px; border-radius: 12px; font-size: 12px; }
    </style>
</head>
<body>
    <h2>ユーザー設定</h2>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <!-- 基本設定・レベル1（全体通知） -->
    <div class="card">
        <h3>アカウント・全体通知設定（レベル1）</h3>
        <form action="{{ route('user.setting.update') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="user_name">ユーザー名</label>
                <input type="text" id="user_name" name="user_name" value="{{ old('user_name', $user->user_name) }}" required>
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_global_notify" value="1" {{ $user->is_global_notify ? 'checked' : '' }}>
                    アカウント全体の通知を有効にする（マスタースイッチ）
                </label>
                <small style="color: #666;">※OFFにすると、すべての車両の通知が一括で停止されます。</small>
            </div>

            <button type="submit">基本設定を保存</button>
        </form>
    </div>

    <!-- Web Push 端末登録 -->
    <div class="card">
        <h3>このブラウザ（端末）のプッシュ通知設定</h3>
        <p style="font-size: 14px; color: #555;">ブラウザを閉じていても通知を受け取るには、この端末を登録してください。</p>
        <p id="push-status" style="font-weight: bold; color: #2563eb;">状態を確認中...</p>
        <button type="button" id="btn-enable-push" style="display:none;">この端末で通知を受け取る（有効化）</button>
        <button type="button" id="btn-disable-push" style="display:none; background-color:#dc2626;">この端末の通知を解除する</button>
    </div>

    <!-- 所属車両ごとの詳細設定（レベル2・3へのリンク） -->
    <div class="card">
        <h3>車両ごとの通知詳細設定（レベル2・3）</h3>
        @forelse($myDevices as $dev)
            <div class="device-row">
                <div>
                    <strong>{{ $dev->device->device_name ?? 'デバイスID: ' . $dev->device_id }}</strong> (ID: {{ $dev->device_id }})<br>
                    @if($dev->is_notify)
                        <span class="badge-on">通知ON</span>
                        <small style="color:#666;">({{ substr($dev->notify_start_time, 0, 5) }} 〜 {{ substr($dev->notify_end_time, 0, 5) }})</small>
                    @else
                        <span class="badge-off">通知OFF</span>
                    @endif
                </div>
                <a href="{{ route('device.notify.setting', ['deviceId' => $dev->device_id, 'from' => 'user_setting']) }}">
                    <button type="button">詳細設定</button>
                </a>
            </div>
        @empty
            <p>所属している車両がありません。</p>
        @endforelse
    </div>

    <p><a href="{{ url('/dselection') }}">← デバイス選択画面へ戻る</a></p>

    <script>
        const vapidPublicKey = "{{ $vapidPubKey }}";
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }

        async function initPushUI() {
            const statusEl = document.getElementById('push-status');
            const btnEnable = document.getElementById('btn-enable-push');
            const btnDisable = document.getElementById('btn-disable-push');

            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                statusEl.textContent = 'このブラウザはWeb Push通知に対応していません。';
                return;
            }

            const registration = await navigator.serviceWorker.register("{{ asset('sw.js') }}");
            const sub = await reg.pushManager.getSubscription();

            if (sub) {
                statusEl.textContent = '✅ この端末は通知を受け取る設定になっています。';
                btnDisable.style.display = 'inline-block';
            } else {
                statusEl.textContent = '⚠️ この端末はまだ通知登録されていません。';
                btnEnable.style.display = 'inline-block';
            }

            btnEnable.onclick = async () => {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    alert('ブラウザの通知権限が拒否されました。ブラウザの設定から通知を許可してください。');
                    return;
                }
                const newSub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
                });
                await fetch("{{ route('push.subscribe') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify(newSub)
                });
                location.reload();
            };

            btnDisable.onclick = async () => {
                if (!sub) return;
                await fetch("{{ route('push.unsubscribe') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ endpoint: sub.endpoint })
                });
                await sub.unsubscribe();
                location.reload();
            };
        }

        initPushUI();
    </script>
</body>
</html>