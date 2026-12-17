@extends('install.layout', ['step' => 2])
@section('content')
    <h1>Databases</h1>
    <p>The software uses <b>two</b> databases: a small <b>control</b> database (clinics, plans, licences) and one for the <b>clinic's own data</b>. On shared hosting, create both first in cPanel, under <i>MySQL Databases</i>, and add the user to both with <b>ALL PRIVILEGES</b>.</p>

    <form method="post" action="{{ route('install.database.save') }}" autocomplete="off">
        @csrf
        <div class="row">
            <div><label for="db_host">Database host</label><input id="db_host" name="db_host" value="{{ old('db_host', $old['db_host'] ?? 'localhost') }}" required></div>
            <div><label for="db_port">Port</label><input id="db_port" name="db_port" value="{{ old('db_port', $old['db_port'] ?? '3306') }}" required></div>
        </div>
        <small>On most shared hosting the host is <code>localhost</code> and the port is <code>3306</code>.</small>

        <hr>
        <h1 style="font-size:1.1rem">Control database</h1>
        <label for="db_name">Database name</label>
        <input id="db_name" name="db_name" value="{{ old('db_name', $old['db_name'] ?? '') }}" required>
        <small>The full name cPanel shows, for example <code>account_control</code>.</small>
        <label for="db_user">User name</label>
        <input id="db_user" name="db_user" value="{{ old('db_user', $old['db_user'] ?? '') }}" required>
        <label for="db_password">Password</label>
        <input id="db_password" name="db_password" type="password" autocomplete="new-password">
        @error('db_name')<div class="err">{{ $message }}</div>@enderror

        <hr>
        <h1 style="font-size:1.1rem">Clinic database</h1>
        <label for="clinic_db">Database name (empty, new)</label>
        <input id="clinic_db" name="clinic_db" value="{{ old('clinic_db', $old['clinic_db'] ?? '') }}" required>
        <small>A different database from the one above, with no tables in it.</small>
        <label for="clinic_db_user">User name (only if it is not the same user)</label>
        <input id="clinic_db_user" name="clinic_db_user" value="{{ old('clinic_db_user', $old['clinic_db_user'] ?? '') }}">
        <label for="clinic_db_password">Password of that user</label>
        <input id="clinic_db_password" name="clinic_db_password" type="password" autocomplete="new-password">
        @error('clinic_db')<div class="err">{{ $message }}</div>@enderror

        <button class="btn">Test and continue</button>
    </form>
@endsection
