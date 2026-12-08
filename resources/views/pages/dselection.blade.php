<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>デバイス選択 - car_temp</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
</head>
<body class="dselection_body">

    <!-- ヘッダー -->
    <header class="app_header">
        <h1>car_temp</h1>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout_btn">ログアウト</button>
        </form>
    </header>

    <!-- メインコンテンツ -->
    <main class="dselection_container">

        <!-- デバイスの選択カード -->
        <section class="dselection_card">
            <h2>デバイスの選択</h2>
            <p class="card_desc">モニタリングする車両の選択</p>

            {{-- エラーメッセージ表示 --}}
            @if ($errors->any())
                <div class="error_box">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($memberDevices->isEmpty())
                <p class="empty_msg">現在所属しているデバイスがありません。</p>
            @else
                <!-- POST送信で look_device を指定してデバイス切り替え -->
                <form action="{{ route('select.device') }}" method="POST">
                    @csrf
                    <div class="select_wrapper">
                        <select name="look_device" id="look_device" required>
                            <option value="" disabled {{ !session('look_device') ? 'selected' : '' }}>-- デバイスを選んでください --</option>
                            @foreach ($memberDevices as $member)
                                @if ($member->device)
                                    <option value="{{ $member->device->device_id }}"
                                        {{ session('look_device') == $member->device->device_id ? 'selected' : '' }}>
                                        {{ $member->device->device_name }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="btn_area">
                        <button type="submit" class="primary_btn">選択</button>
                    </div>
                </form>
            @endif
        </section>

        <!-- アカウント・通知設定カード -->
        <section class="dselection_card settings_card">
            <h2>アカウント・通知設定</h2>
            <div class="btn_area">
                {{-- ※設定画面のルートが決まったら href="{{ route('...') }}" に変更してください --}}
                <a href="user-setting" class="primary_btn">設定へ</a>
            </div>
        </section>

    </main>

</body>
</html>