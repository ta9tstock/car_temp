<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ログイン</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
</head>
<body>
    <div class="login_box">
        <h1>ログイン</h1>

        

        <!-- ログインフォーム -->
        <form action="{{ route('login') }}" method="POST">
            @csrf

            <div>
                <label for="user_email">ユーザーID:</label><br>
                <!-- email形式チェックを外し、通常のテキスト入力として受け付けます -->
                <input type="text" id="user_email" name="user_email" value="{{ old('user_email') }}" required autofocus>
            </div>

            <br>

            <div>
                <label for="user_password">パスワード:</label><br>
                <input type="password" id="user_password" name="user_password" required>
            </div>

            <br>

            <!-- エラーメッセージ表示 -->
        @if ($errors->any())
            <div style="color: red;">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li class="error">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

            <button type="submit">ログイン</button>
        </form>

        <hr>

        <p>
            アカウントをお持ちでない方:
            <a href="{{ route('create.account') }}">アカウント作成画面へ</a>
        </p>
    </div>
</body>
</html>