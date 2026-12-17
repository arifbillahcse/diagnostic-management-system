@extends('install.layout', ['step' => 4])
@section('content')
    <h1>Installed</h1>
    <p>The software is ready. This installer has locked itself and will not open again.</p>
    <a class="btn" href="{{ $loginUrl }}">Open the sign-in page</a>

    <hr>
    <h1 style="font-size:1.1rem">1. Save the backup passphrase now</h1>
    <p>Backups are encrypted with this passphrase. <b>It is shown only here.</b> Without it a backup cannot be restored. Keep a copy somewhere other than this server.</p>
    <pre>{{ $passphrase }}</pre>

    <h1 style="font-size:1.1rem">2. Add two cron jobs</h1>
    <p>In cPanel, open <i>Cron Jobs</i> and add both, each <b>every minute</b>. They run the daily tasks (nightly backup, licence checks) and send messages. Check the PHP path: it should be a PHP 8.3 or newer.</p>
    @foreach ($cron as $line)
        <pre>* * * * * {{ $line }}</pre>
    @endforeach

    <h1 style="font-size:1.1rem">3. Remove the setup file</h1>
    <p>The file <code>storage/setup-code.txt</code> has been deleted. If it is still there, delete it yourself.</p>

    <div class="warn">The owner can sign in now. Set up two-step sign-in on the first sign-in, and change the owner's password under My account if it was shared with anyone.</div>
@endsection
