@extends('install.layout', ['step' => 3])
@section('content')
    <h1>Clinic and owner</h1>
    <p>The databases work. Now the first clinic and the owner who will sign in and set everything else up.</p>

    @error('install')<div class="err">{{ $message }}</div>@enderror

    <form method="post" action="{{ route('install.run') }}" autocomplete="off">
        @csrf
        <label for="clinic_name">Clinic name</label>
        <input id="clinic_name" name="clinic_name" value="{{ old('clinic_name') }}" required>
        @error('clinic_name')<div class="err">{{ $message }}</div>@enderror

        <label for="domain">Address of this site</label>
        <input id="domain" name="domain" value="{{ old('domain', $host) }}" required>
        <small>Exactly what is typed in the browser, without https://. If this is wrong, the site will say "not found".</small>
        @error('domain')<div class="err">{{ $message }}</div>@enderror

        <label for="owner_name">Owner's name</label>
        <input id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required>
        @error('owner_name')<div class="err">{{ $message }}</div>@enderror

        <label for="owner_email">Owner's email (used to sign in)</label>
        <input id="owner_email" name="owner_email" type="email" value="{{ old('owner_email') }}" required>
        @error('owner_email')<div class="err">{{ $message }}</div>@enderror

        <label for="owner_password">Owner's password</label>
        <input id="owner_password" name="owner_password" type="password" autocomplete="new-password" required>
        <small>At least 10 characters, with letters and numbers.</small>
        @error('owner_password')<div class="err">{{ $message }}</div>@enderror

        <label for="owner_password_confirmation">Type the password again</label>
        <input id="owner_password_confirmation" name="owner_password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn">Install</button>
        <p style="margin-top:10px"><small>This can take up to a minute. Do not close the page.</small></p>
    </form>
@endsection
