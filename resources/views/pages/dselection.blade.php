<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>デバイス選択</title>
</head>
<body>
    <h1>デバイス選択画面 (dselection)</h1>
    
    {{-- エラーメッセージ表示 --}}
    @if ($errors->any())
        <div style="color: red; margin-bottom: 1em;">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($memberDevices->isEmpty())
        <p>現在所属しているデバイスがありません。</p>
    @else
    <!-- POST送信で look_device を指定してデバイス切り替え -->
   <form action="{{ route('select.device') }}" method="POST">
            @csrf
            <label for="look_device">デバイスを選択:</label>
            <select name="look_device" id="look_device" required>
                <option value="" disabled selected>-- デバイスを選んでください --</option>
                @foreach ($memberDevices as $member)
                    @if ($member->device)
                        <option value="{{ $member->device->device_id }}"
                            {{ session('look_device') == $member->device->device_id ? 'selected' : '' }}>
                            {{ $member->device->device_name }} (ID: {{ $member->device->device_id }})
                        </option>
                    @endif
                @endforeach
            </select>
            <button type="submit">このデバイスを選択してTOPへ</button>
        </form>
    @endif

    <hr>

    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit">ログアウト</button>
    </form>
</body>
</html>