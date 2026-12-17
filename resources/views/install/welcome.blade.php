@extends('install.layout', ['step' => 1])
@section('content')
    <h1>Welcome</h1>
    <p>This sets up the software on this server in a few minutes: it checks the server, connects the databases, and creates your first clinic and its owner account.</p>

    <ul class="checks">
        @foreach ($checks as $check)
            <li>
                <span class="{{ $check['ok'] ? 'ok' : 'no' }}">{{ $check['ok'] ? 'OK' : 'FIX' }}</span> {{ $check['label'] }}
                @unless ($check['ok'])<small>{{ $check['fix'] }}</small>@endunless
            </li>
        @endforeach
    </ul>

    @unless ($passes)
        <div class="warn">Fix the items marked FIX, then reload this page.</div>
    @endunless

    <hr>
    <h1 style="font-size:1.15rem">Prove you own this server</h1>
    <p>So that nobody else can install on your server first, the installer asks for a secret word that only you can put on it.</p>
    <ol style="color:var(--mu);padding-left:20px">
        <li>In cPanel File Manager, open the project folder, then the <code>storage</code> folder.</li>
        <li>Create a new file there named <code>setup-code.txt</code>.</li>
        <li>Put any secret word in it, at least 8 characters, and save. Then type the same word here.</li>
    </ol>
    @if ($passes && ! $codeExists)
        <div class="warn">The file <code>storage/setup-code.txt</code> was not found yet (or its word is too short).</div>
    @endif

    <form method="post" action="{{ route('install.code') }}">
        @csrf
        <label for="code">Secret word from setup-code.txt</label>
        <input id="code" name="code" type="password" autocomplete="off" required>
        @error('code')<div class="err">{{ $message }}</div>@enderror
        <button class="btn" @disabled(! $passes)>Continue</button>
    </form>
@endsection
