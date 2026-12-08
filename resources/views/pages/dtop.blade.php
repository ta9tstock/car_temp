<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>デバイスTOP - car_temp</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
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
<body class="dtop_body">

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

    <!-- 常時表示ヘッダーエリア -->
    <div class="sticky_header_wrap">
        <header class="app_header">
            {{-- コントローラーから $deviceName が渡されていれば表示、なければ $deviceId を表示 --}}
            <h1>{{ $deviceName ?? $deviceId }}</h1>
            <a href="{{ route('dselection') }}" class="header_switch_btn">車両切替</a>
        </header>

        <!-- サブナビゲーションバー（予測・設定への導線） -->
        <nav class="sub_nav_bar">
            <a href="{{ route('dprediction') }}">温度予測</a>
            <a href="{{ route('dsetting') }}">デバイス設定</a>
            <a href="{{ route('user.setting') }}">通知・ユーザー設定</a>
        </nav>
    </div>

    <!-- メインコンテンツ -->
    <main class="dtop_container">

        <!-- 警告アラート表示 -->
        @if(!empty($alertMembers))
            <div class="alert_banner">
                <div class="alert_banner_title">⚠警告：{{ count($alertMembers) }}名の快適温度を超過しています</div>
                <ul class="alert_banner_list">
                    @foreach($alertMembers as $alert)
                        <li>
                            <strong>{{ $alert['name'] }}</strong> さん：
                            @if($alert['type'] === 'high')
                                上限 <strong>{{ $alert['limit'] }}℃</strong> を超過（暑すぎます）
                            @else
                                下限 <strong>{{ $alert['limit'] }}℃</strong> を下回っています（寒すぎます）
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 現在の情報カード -->
        <section class="dtop_card">
            <h2 class="dtop_card_title">現在の情報</h2>

            <!-- ステータスメッセージ表示領域 -->
            <div id="status-message" class="status_msg"></div>

            <!-- 温度データの表示領域 -->
            <div id="temp-container">
                @if ($latestTemp)
                    <!-- 車内温度メインボックス -->
                    <div class="in_temp_box">
                        <div class="temp_label">車内温度</div>
                        <div class="in_temp_value">
                            <span id="val-in-temp">{{ $latestTemp->in_temp }}</span><span class="in_temp_unit">℃</span>
                        </div>
                    </div>

                    <!-- 外気温・湿度 2カラム -->
                    <div class="sub_metrics_grid">
                        <div class="metric_item">
                            <div class="temp_label">外気温</div>
                            <div class="sub_temp_value">
                                <span id="val-out-temp">{{ $latestTemp->out_temp ?? '-' }}</span><span class="sub_temp_unit">℃</span>
                            </div>
                        </div>
                        <div class="metric_item">
                            <div class="temp_label">湿度</div>
                            <div class="sub_temp_value">
                                <span id="val-humidity">{{ $latestTemp->humidity ?? '-' }}</span><span class="sub_temp_unit">%</span>
                            </div>
                        </div>
                    </div>

                    <!-- 最終測定時間 -->
                    <div class="measured_time_area">
                        <div class="measured_time_label">最終測定時間</div>
                        <div class="measured_time_value" id="val-created-time">{{ $latestTemp->created_time }}</div>
                    </div>
                @else
                    <p id="no-data-msg" class="empty_msg">※登録されている温度データがありません。</p>
                @endif
            </div>

            <!-- 最新温度の取得ボタン -->
            <div class="btn_area">
                <button type="button" id="btn-get-temp" class="primary_btn dtop_fetch_btn" onclick="sendRaspiCommand('get_temp')">
                    最新温度の取得
                </button>
            </div>
        </section>

    </main>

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
            statusMessage.style.color = isError ? '#dc2626' : '#15803d';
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
            }, 1500);
        }

        // 温度表示エリアのDOM書き換え（新デザイン対応版）
        function updateTempTable(temp) {
            const container = document.getElementById('temp-container');
            const outTemp = temp.out_temp !== null && temp.out_temp !== undefined ? temp.out_temp : '-';
            const humidity = temp.humidity !== null && temp.humidity !== undefined ? temp.humidity : '-';

            container.innerHTML = `
                <div class="in_temp_box">
                    <div class="temp_label">車内温度</div>
                    <div class="in_temp_value">
                        <span id="val-in-temp">${temp.in_temp}</span><span class="in_temp_unit">℃</span>
                    </div>
                </div>

                <div class="sub_metrics_grid">
                    <div class="metric_item">
                        <div class="temp_label">外気温</div>
                        <div class="sub_temp_value">
                            <span id="val-out-temp">${outTemp}</span><span class="sub_temp_unit">℃</span>
                        </div>
                    </div>
                    <div class="metric_item">
                        <div class="temp_label">湿度</div>
                        <div class="sub_temp_value">
                            <span id="val-humidity">${humidity}</span><span class="sub_temp_unit">%</span>
                        </div>
                    </div>
                </div>

                <div class="measured_time_area">
                    <div class="measured_time_label">最終測定時間</div>
                    <div class="measured_time_value" id="val-created-time">${temp.created_time}</div>
                </div>
            `;
        }
    </script>
</body>
</html>