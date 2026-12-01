<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Organisasi platform | Arunaya</title>
</head>
<body>
    <main>
        <h1>Organisasi</h1>
        <ul>
            @forelse ($organizations as $organization)
                <li>
                    <a href="{{ route('organizations.show', $organization) }}">
                        {{ $organization->name }} ({{ $organization->type }})
                    </a>
                </li>
            @empty
                <li>Belum ada organisasi.</li>
            @endforelse
        </ul>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    </main>
</body>
</html>
