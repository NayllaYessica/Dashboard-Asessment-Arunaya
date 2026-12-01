<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Undangan Arunaya</title>
</head>
<body>
    <main>
        <h1>Undangan Arunaya</h1>
        <p>Undangan untuk <strong>{{ $invitation->email }}</strong>.</p>

        @if ($existingAccount && ! $authenticatedUser)
            <p>Masuk dengan akun ini untuk menerima undangan dan menambahkan keanggotaan.</p>
            <a href="{{ route('login') }}">Masuk untuk melanjutkan</a>
        @else
            <form method="post" action="{{ route('invitations.accept', ['token' => request()->route('token')]) }}">
                @csrf
                @if (! $existingAccount)
                    <label for="name">Nama</label>
                    <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
                    @error('name')
                        <p role="alert">{{ $message }}</p>
                    @enderror

                    <label for="password">Buat kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required>
                    @error('password')
                        <p role="alert">{{ $message }}</p>
                    @enderror

                    <label for="password_confirmation">Ulangi kata sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                @endif

                <button type="submit">
                    {{ $existingAccount ? 'Terima undangan' : 'Buat akun dan terima undangan' }}
                </button>
            </form>
        @endif
    </main>
</body>
</html>
