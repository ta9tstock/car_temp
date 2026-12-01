<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>車両通知設定 - {{ $device->device_name ?? '' }}</title>
    <style>
        body { font-family: sans-serif; max-width: 650px; margin: 20px auto; padding: 0 15px; color: #333; }
        .card { border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin-bottom: 20px; background: #fff; }
        .form-group { margin-bottom: 18px; }
        label.title { display: block; font-weight: bold; margin-bottom: 6px; }
        input[type="time"], input[type="number"], select { padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
    </style>
</head>
<body>
    <h2>車両ごとの通知詳細設定</h2>
    <p>対象車両：<strong>{{ $device->device_name ?? 'デバイスID: ' . $member->device_id }}</strong></p>

    <form action="{{ route('device.notify.update', ['deviceId' => $member->device_id]) }}" method="POST">
        @csrf
        <input type="hidden" name="from" value="{{ $from }}">

        <!-- レベル2：この車の通知 ON/OFF -->
        <div class="card">
            <h3>レベル2：車両別スイッチ</h3>
            <label>
                <input type="checkbox" name="is_notify" value="1" {{ $member->is_notify ? 'checked' : '' }}>
                この車両からの通知を受け取る
            </label>
        </div>

        <!-- レベル3：詳細条件設定 -->
        <div class="card">
            <h3>レベル3：通知条件・時間帯設定</h3>

            <div class="form-group">
                <label class="title">1. 誰の設定温度を基準にしますか？</label>
                <label style="display:block; margin-bottom:5px;">
                    <input type="radio" name="notify_target" value="all" {{ $member->notify_target === 'all' ? 'checked' : '' }}>
                    チームメンバー全員の設定（誰か1人でも快適温度を超えたら通知）
                </label>
                <label style="display:block;">
                    <input type="radio" name="notify_target" value="self" {{ $member->notify_target === 'self' ? 'checked' : '' }}>
                    自分自身の設定のみ（自分の快適温度を超えた時だけ通知）
                </label>
            </div>

            <div class="form-group">
                <label class="title">2. 通知するアラートの種類</label>
                <label style="margin-right: 15px;">
                    <input type="checkbox" name="notify_high" value="1" {{ $member->notify_high ? 'checked' : '' }}>
                    高温アラート（上限温度を超過）
                </label>
                <label>
                    <input type="checkbox" name="notify_low" value="1" {{ $member->notify_low ? 'checked' : '' }}>
                    低温アラート（下限温度を下回る）
                </label>
            </div>

            <div class="form-group">
                <label class="title">3. 通知を受け取る時間帯</label>
                <input type="time" name="notify_start_time" value="{{ substr($member->notify_start_time, 0, 5) }}" required>
                〜
                <input type="time" name="notify_end_time" value="{{ substr($member->notify_end_time, 0, 5) }}" required>
                <br><small style="color:#666;">※例：06:00 〜 10:00（22:00 〜 06:00 のように日をまたぐ設定も可能です）</small>
            </div>

            <div class="form-group">
                <label class="title">4. 再通知までの待機時間（クールダウン）</label>
                <input type="number" name="cooldown_minutes" value="{{ $member->cooldown_minutes }}" min="1" max="1440" required style="width: 80px;"> 分間は同じ通知を再送しない
                <br><small style="color:#666;">※初期値は60分（1時間）です。</small>
            </div>
        </div>

        <button type="submit">設定を保存する</button>
    </form>

    <p style="margin-top: 20px;">
        @if($from === 'user_setting')
            <a href="{{ route('user.setting') }}">← ユーザー設定画面へ戻る</a>
        @else
            <a href="{{ url('/dsetting') }}">← 車の設定画面へ戻る</a>
        @endif
    </p>
</body>
</html>