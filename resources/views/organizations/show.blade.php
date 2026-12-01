<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $organization->name }} | Arunaya</title>
</head>
<body>
    <main>
        <h1>{{ $organization->name }}</h1>
        <p>Konteks organisasi penerima dana.</p>
        <a href="{{ route('organizations.index') }}">Pilih organisasi</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    </main>
</body>
</html>
