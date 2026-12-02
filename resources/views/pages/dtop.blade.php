<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>デバイスTOP</title>
    <style>
        /* 画面ロック用オーバーレイ */
        #loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.55);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            color: #fff;
            text-align: center;
        }
        #loading-overlay.active {
            display: flex;
        }
        .loading-box {
            background: #222;
            padding: 25px 40px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        .spinner {
            margin: 0 auto 15px;
            width: 36px;
            height: 36px;
            border: 4px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- 画面ロック用オーバーレイ -->
    <div id="loading-overlay">
        <div class="loading-box">
            <div class="spinner"></div>
            <p id="loading-message" style="margin: 0; font-size: 16px; font-weight: bold;">
                コマンド送信中...<br>
                <small style="font-weight: normal;">ラズパイからの応答を待っています</small>
            </p>
        </div>
    </div>

    <h1>デバイスTOP画面 - 温度など表示 (dtop)</h1>
    <p><strong>選択中デバイス ID:</strong> {{ $deviceId }}</p>

    <!-- ナビゲーション -->
    <nav>
        <ul>
            <li><a href="{{ route('dselection') }}">← デバイス選択へ戻る</a></li>
            <li><a href="{{ route('dprediction') }}">予測画面へ</a></li>
            <li><a href="{{ route('dsetting') }}">設定画面へ</a></li>
            <li><a href="{{ route('user.setting') }}">ユーザー設定・通知登録</a></li>
        </ul>
    </nav>

    <hr>

    <!-- ステータスメッセージ表示領域 -->
    <div id="status-message" style="margin-bottom: 10px; font-weight: bold;"></div>

    <!-- ラズパイ操作ボタン -->
    <button type="button" id="btn-get-temp" onclick="sendRaspiCommand('get_temp')">
        最新温度を取得
    </button>

    <br><br>
    @if(!empty($alertMembers))
    <div style="background-color: #fee2e2; border: 2px solid #ef4444; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
        <strong>⚠️ 警告：現在 {{ count($alertMembers) }} 名の快適温度を超過しています（車内温度: {{ $latestTemp->in_temp }}℃）</strong>
        <ul style="margin: 8px 0 0 20px; padding: 0;">
            @foreach($alertMembers as $alert)
                <li>
                    <strong>{{ $alert['name'] }}</strong> さん：
                    @if($alert['type'] === 'high')
                        上限設定 <strong>{{ $alert['limit'] }}℃</strong> を超過しています（暑すぎます）
                    @else
                        下限設定 <strong>{{ $alert['limit'] }}℃</strong> を下回っています（寒すぎます）
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif

    <!-- 温度データの表示 -->
    <h2>最新の測定情報</h2>
    <div id="temp-container">
        @if ($latestTemp)
            <table border="1" cellpadding="5">
                <tr>
                    <th>車内温度 (in_temp)</th>
                    <td id="val-in-temp">{{ $latestTemp->in_temp }} ℃</td>
                </tr>
                <tr>
                    <th>外気温 (out_temp)</th>
                    <td id="val-out-temp">{{ $latestTemp->out_temp ?? '-' }} ℃</td>
                </tr>
                <tr>
                    <th>湿度 (humidity)</th>
                    <td id="val-humidity">{{ $latestTemp->humidity ?? '-' }} %</td>
                </tr>
                <tr>
                    <th>登録日時 (created_time)</th>
                    <td id="val-created-time">{{ $latestTemp->created_time }}</td>
                </tr>
            </table>
        @else
            <p id="no-data-msg">※登録されている温度データがありません。</p>
        @endif
    </div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const overlay = document.getElementById('loading-overlay');
        const btnGetTemp = document.getElementById('btn-get-temp');
        const statusMessage = document.getElementById('status-message');

        let pollingTimer = null;

        // 画面ロックの切り替え
        function setScreenLock(isLocked) {
            if (isLocked) {
                overlay.classList.add('active');
                btnGetTemp.disabled = true;
            } else {
                overlay.classList.remove('active');
                btnGetTemp.disabled = false;
            }
        }

        // メッセージ表示
        function showMessage(text, isError = false) {
            statusMessage.style.color = isError ? 'red' : 'green';
            statusMessage.textContent = text;
        }

        // コマンド送信処理
        async function sendRaspiCommand(commandName) {
            setScreenLock(true);
            showMessage('');

            try {
                const res = await fetch("{{ route('dtop.command') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ command: commandName })
                });

                const data = await res.json();

                if (!res.ok || data.status !== 'success') {
                    setScreenLock(false);
                    showMessage(data.message || 'コマンド送信に失敗しました。', true);
                    return;
                }

                // 送信成功後、実行完了をポーリングで監視（最大15秒）
                startPolling(data.command_id, data.last_temp_time);

            } catch (err) {
                setScreenLock(false);
                showMessage('通信エラーが発生しました。', true);
            }
        }

        // 実行完了・タイムアウト監視
        function startPolling(commandId, lastTempTime) {
            const startTime = Date.now();
            const timeoutMs = 15000; // 15秒でタイムアウト

            pollingTimer = setInterval(async () => {
                // フロント側でのタイムアウト判定
                if (Date.now() - startTime > timeoutMs) {
                    clearInterval(pollingTimer);
                    setScreenLock(false);
                    showMessage('タイムアウト：ラズパイが実行されませんでした。電源や通信状態を確認してください。', true);
                    return;
                }

                try {
                    const url = new URL("{{ route('dtop.command.status') }}");
                    url.searchParams.append('command_id', commandId);
                    if (lastTempTime) {
                        url.searchParams.append('last_temp_time', lastTempTime);
                    }

                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();

                    if (data.state === 'completed') {
                        clearInterval(pollingTimer);
                        updateTempTable(data.temp);
                        setScreenLock(false);
                        showMessage('最新の温度を取得しました！', false);
                    } else if (data.state === 'timeout') {
                        clearInterval(pollingTimer);
                        setScreenLock(false);
                        showMessage('タイムアウト：有効期限内にラズパイが実行されませんでした。', true);
                    }
                } catch (err) {
                    // 一時的なネットワーク揺らぎは無視して次のポーリングへ
                }
            }, 1500); // 1.5秒ごとに確認
        }

        // 温度テーブルのDOM書き換え
        function updateTempTable(temp) {
            const container = document.getElementById('temp-container');
            container.innerHTML = `
                <table border="1" cellpadding="5">
                    <tr>
                        <th>車内温度 (in_temp)</th>
                        <td id="val-in-temp">${temp.in_temp} ℃</td>
                    </tr>
                    <tr>
                        <th>外気温 (out_temp)</th>
                        <td id="val-out-temp">${temp.out_temp} ℃</td>
                    </tr>
                    <tr>
                        <th>湿度 (humidity)</th>
                        <td id="val-humidity">${temp.humidity} %</td>
                    </tr>
                    <tr>
                        <th>登録日時 (created_time)</th>
                        <td id="val-created-time">${temp.created_time}</td>
                    </tr>
                </table>
            `;
        }
    </script>
</body>
</html>