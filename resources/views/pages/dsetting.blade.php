<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>快適温度設定 - car_temp</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
</head>
<body class="dtop_body">

    <!-- 常時表示ヘッダーエリア -->
    <div class="sticky_header_wrap">
        <header class="app_header">
            <h1>{{ $deviceName ?? 'デバイスID: ' . $deviceId }}</h1>
            <a href="{{ route('dtop') }}" class="header_switch_btn">TOPへ戻る</a>
        </header>

        <!-- サブナビゲーションバー -->
        <nav class="sub_nav_bar">
            <a href="{{ route('dtop') }}">現在の温度</a>
            <a href="{{ route('dprediction') }}">温度予測</a>
            <a href="{{ route('dsetting') }}" class="active">快適温度設定</a>
            <a href="{{ route('user.setting') }}">通知設定</a>
        </nav>
    </div>

    <!-- メインコンテンツ -->
    <main class="dtop_container">

        <!-- バリデーションエラー表示 -->
        @if ($errors->any())
            <div class="alert_banner">
                <div class="alert_banner_title">⚠ 入力内容を確認してください</div>
                <ul class="alert_banner_list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 完了メッセージ表示 -->
        @if (session('success'))
            <div class="success_banner">
                {{ session('success') }}
            </div>
        @endif

        <!-- カード1：メンバーの快適温度一覧（閲覧＋モーダル起動） -->
        <section class="dtop_card setting_section_card">
            <div class="card_title_row">
                <h2 class="dtop_card_title" style="margin-bottom: 0;">快適温度一覧</h2>
                <button type="button" class="add_trigger_btn" onclick="openModal('add-modal')">
                    ＋ 新規追加
                </button>
            </div>

            @if ($tempSettings->isEmpty())
                <p class="empty_msg">設定されている温度データはありません。<br>右上の「＋ 新規追加」から登録できます。</p>
            @else
                <div class="compact_setting_list">
                    @foreach ($tempSettings as $setting)
                        <div class="compact_setting_row">
                            <div class="compact_member_info">
                                <div class="member_name">
                                    {{ $setting->user->user_name ?? '不明' }}
                                    <span class="member_id_tag">ID: {{ $setting->user_id }}</span>
                                </div>
                                <div class="temp_range_display">
                                    <span class="temp_badge temp_badge_max">上限 {{ $setting->MAX_temp }}℃</span>
                                    <span class="temp_badge temp_badge_min">下限 {{ $setting->MIN_temp }}℃</span>
                                </div>
                            </div>

                            <button type="button"
                                class="edit_trigger_btn"
                                data-name="{{ $setting->user->user_name ?? '不明' }} (ID: {{ $setting->user_id }})"
                                data-max="{{ $setting->MAX_temp }}"
                                data-min="{{ $setting->MIN_temp }}"
                                data-update-url="{{ route('temp_settings.update', $setting->temp_settings_id) }}"
                                data-delete-url="{{ route('temp_settings.destroy', $setting->temp_settings_id) }}"
                                onclick="openEditModal(this)">
                                編集
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- カード2：車両の通知詳細設定への導線 -->
        <section class="dtop_card setting_section_card">
            <h2 class="dtop_card_title">この車両の通知ルール設定</h2>
            <p class="card_desc" style="margin-bottom: 18px;">
                通知のON/OFF、通知する時間帯、再通知までの待機時間を設定できます。
            </p>
            <div class="btn_area">
                <a href="{{ route('device.notify.setting', ['deviceId' => session('look_device'), 'from' => 'dsetting']) }}" class="outline_nav_btn">
                    通知詳細設定（時間帯・対象）へ
                </a>
            </div>
        </section>

    </main>

    <!-- =========================================
         モーダル1：新規温度設定の追加
    ========================================= -->
    <div id="add-modal" class="modal_overlay" onclick="handleOverlayClick(event, 'add-modal')">
        <div class="modal_box">
            <div class="modal_header">
                <h3>新規温度設定の追加</h3>
                <button type="button" class="modal_close_btn" onclick="closeModal('add-modal')" aria-label="閉じる">×</button>
            </div>

            <form action="{{ route('temp_settings.store') }}" method="POST">
                @csrf
                <div class="form_block">
                    <label for="add_user_id" class="form_block_label">対象ユーザー</label>
                    <div class="select_wrapper setting_select">
                        <select name="user_id" id="add_user_id" required>
                            @foreach ($members as $member)
                                <option value="{{ $member->user_id }}">{{ $member->user_name }} (ID: {{ $member->user_id }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="temp_input_grid" style="margin-bottom: 24px;">
                    <div class="temp_input_box">
                        <label for="add_MAX_temp">最高温度 (MAX)</label>
                        <div class="unit_input_wrap">
                            <input type="number" step="0.1" name="MAX_temp" id="add_MAX_temp" placeholder="28" required>
                            <span>℃</span>
                        </div>
                    </div>
                    <div class="temp_input_box">
                        <label for="add_MIN_temp">最低温度 (MIN)</label>
                        <div class="unit_input_wrap">
                            <input type="number" step="0.1" name="MIN_temp" id="add_MIN_temp" placeholder="15" required>
                            <span>℃</span>
                        </div>
                    </div>
                </div>

                <div class="modal_footer_actions">
                    <button type="submit" class="primary_btn modal_submit_btn">追加する</button>
                    <button type="button" class="modal_cancel_btn" onclick="closeModal('add-modal')">キャンセル</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =========================================
         モーダル2：快適温度の編集・削除
    ========================================= -->
    <div id="edit-modal" class="modal_overlay" onclick="handleOverlayClick(event, 'edit-modal')">
        <div class="modal_box">
            <div class="modal_header">
                <h3>快適温度の編集</h3>
                <button type="button" class="modal_close_btn" onclick="closeModal('edit-modal')" aria-label="閉じる">×</button>
            </div>

            <p id="edit-target-name" class="modal_target_user"></p>

            <!-- 更新フォーム -->
            <form id="edit-form" action="" method="POST">
                @csrf
                @method('PUT')
                <div class="temp_input_grid" style="margin-bottom: 24px;">
                    <div class="temp_input_box">
                        <label for="edit_MAX_temp">最高温度 (MAX)</label>
                        <div class="unit_input_wrap">
                            <input type="number" step="0.1" name="MAX_temp" id="edit_MAX_temp" required>
                            <span>℃</span>
                        </div>
                    </div>
                    <div class="temp_input_box">
                        <label for="edit_MIN_temp">最低温度 (MIN)</label>
                        <div class="unit_input_wrap">
                            <input type="number" step="0.1" name="MIN_temp" id="edit_MIN_temp" required>
                            <span>℃</span>
                        </div>
                    </div>
                </div>

                <div class="modal_footer_actions">
                    <button type="submit" class="primary_btn modal_submit_btn">変更を保存する</button>
                    <button type="button" class="modal_cancel_btn" onclick="closeModal('edit-modal')">キャンセル</button>
                </div>
            </form>

            <!-- 削除フォーム（モーダル下部に分離配置） -->
            <div class="modal_danger_zone">
                <form id="delete-form" action="" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="danger_outline_btn" style="width: 100%; padding: 10px;" onclick="return confirm('このユーザーの温度設定を削除しますか？')">
                        この設定を削除する
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
            document.body.style.overflow = 'hidden'; // 背景スクロール固定
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            document.body.style.overflow = '';
        }

        // 背景の暗い部分をクリックしたら閉じる
        function handleOverlayClick(event, modalId) {
            if (event.target.id === modalId) {
                closeModal(modalId);
            }
        }

        // 編集モーダルに該当ユーザーの値をセットして開く
        function openEditModal(btn) {
            document.getElementById('edit-target-name').textContent = btn.dataset.name;
            document.getElementById('edit_MAX_temp').value = btn.dataset.max;
            document.getElementById('edit_MIN_temp').value = btn.dataset.min;
            document.getElementById('edit-form').action = btn.dataset.updateUrl;
            document.getElementById('delete-form').action = btn.dataset.deleteUrl;
            openModal('edit-modal');
        }

        // ESCキーでもモーダルを閉じる
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal('add-modal');
                closeModal('edit-modal');
            }
        });
    </script>

</body>
</html>