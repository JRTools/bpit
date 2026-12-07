<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MCP-Zugriff autorisieren · BPIT</title>
</head>
<body>
    <main>
        <h1>MCP-Zugriff autorisieren</h1>
        <p><strong>{{ $client->name }}</strong> möchte mit deinem BPIT-Konto Lerninhalte lesen, bearbeiten und veröffentlichen.</p>
        <p>Angemeldet als {{ $user->email }}</p>
        @if (request()->query('redirect_uri'))
            <p>Rückleitung an <code>{{ request()->query('redirect_uri') }}</code></p>
        @endif
        <form method="POST" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <input type="hidden" name="state" value="{{ request()->query('state') }}">
            <button type="submit">Zugriff erlauben</button>
        </form>
        <form method="POST" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <input type="hidden" name="state" value="{{ request()->query('state') }}">
            <button type="submit">Ablehnen</button>
        </form>
    </main>
</body>
</html>
