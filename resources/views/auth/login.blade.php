<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Arunaya</title>
</head>
<body>
    <main>
        <h1>Masuk ke Arunaya</h1>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            @error('email')
                <p role="alert">{{ $message }}</p>
            @enderror

            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password')
                <p role="alert">{{ $message }}</p>
            @enderror

            <label>
                <input name="remember" type="checkbox" value="1">
                Ingat saya
            </label>
            <button type="submit">Masuk</button>
        </form>
        <p>Akun hanya dapat dibuat melalui undangan.</p>
    </main>
</body>
</html>
