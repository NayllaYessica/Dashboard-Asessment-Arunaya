<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Organisasi saya | Arunaya</title>
</head>
<body>
    <main>
        <h1>Organisasi saya</h1>
        <ul>
            @foreach ($organizations as $organization)
                <li>
                    <a href="{{ route('organizations.show', $organization) }}">{{ $organization->name }}</a>
                </li>
            @endforeach
        </ul>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    </main>
</body>
</html>
