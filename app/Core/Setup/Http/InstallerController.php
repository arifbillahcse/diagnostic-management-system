<?php

declare(strict_types=1);

namespace App\Core\Setup\Http;

use App\Core\Setup\Actions\RunInstall;
use App\Core\Setup\DatabaseProbe;
use App\Core\Setup\InstallState;
use App\Core\Setup\Requirements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/** The installer screens. The work is in RunInstall; this only collects and shows. */
final class InstallerController
{
    public function welcome(Requirements $requirements, InstallState $state): View
    {
        return view('install.welcome', [
            'checks' => $requirements->checks(),
            'passes' => $requirements->passes(),
            'codeExists' => $state->codeExists(),
            'authorized' => (bool) session('install.ok'),
        ]);
    }

    public function code(Request $request, InstallState $state, Requirements $requirements): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:200']]);

        if (! $requirements->passes()) {
            return back()->withErrors(['code' => 'Fix the items marked above first, then try again.']);
        }

        $who = (string) $request->ip();

        if ($state->tooManyTries($who)) {
            return back()->withErrors(['code' => 'Too many wrong tries. Wait ten minutes and try again.']);
        }

        if (! $state->codeMatches((string) $request->input('code'))) {
            $state->recordWrongTry($who);

            return back()->withErrors(['code' => 'That is not the word in the setup file, or the file is missing or too short (at least 8 characters).']);
        }

        $state->clearTries($who);
        session(['install.ok' => true]);

        return redirect('/install/database');
    }

    public function database(): View|RedirectResponse
    {
        if (! session('install.ok')) {
            return redirect('/install');
        }

        return view('install.database', ['old' => session('install.db', [])]);
    }

    public function saveDatabase(Request $request, DatabaseProbe $probe): RedirectResponse
    {
        if (! session('install.ok')) {
            return redirect('/install');
        }

        $name = ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'];
        $sqlite = config('database.connections.control.driver') === 'sqlite';

        $data = $request->validate([
            'db_host' => ['required', 'string', 'max:255'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_name' => $sqlite ? ['required', 'string', 'max:500'] : $name,
            'db_user' => $sqlite ? ['nullable', 'string', 'max:32'] : [...$name, 'max:32'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'clinic_db' => $sqlite ? ['nullable', 'string', 'max:500'] : $name,
            'clinic_db_user' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_]+$/'],
            'clinic_db_password' => ['nullable', 'string', 'max:255'],
        ]);

        $data['db_password'] = (string) ($data['db_password'] ?? '');

        $control = $probe->check($data['db_host'], (int) $data['db_port'], $data['db_name'], (string) ($data['db_user'] ?? ''), $data['db_password']);

        if (! $control['ok']) {
            return back()->withInput($request->except('db_password', 'clinic_db_password'))->withErrors(['db_name' => 'Control database: '.$control['message']]);
        }

        if (filled($data['clinic_db'] ?? null)) {
            $user = filled($data['clinic_db_user'] ?? null) ? $data['clinic_db_user'] : (string) ($data['db_user'] ?? '');
            $password = filled($data['clinic_db_user'] ?? null) ? (string) ($data['clinic_db_password'] ?? '') : $data['db_password'];
            $clinic = $probe->check($data['db_host'], (int) $data['db_port'], $data['clinic_db'], $user, $password);

            if (! $clinic['ok']) {
                return back()->withInput($request->except('db_password', 'clinic_db_password'))->withErrors(['clinic_db' => 'Clinic database: '.$clinic['message']]);
            }

            if ($clinic['tables'] > 0) {
                return back()->withInput($request->except('db_password', 'clinic_db_password'))->withErrors(['clinic_db' => 'The clinic database is not empty. Use a new, empty database for the clinic.']);
            }
        }

        session(['install.db' => $data]);

        return redirect('/install/clinic');
    }

    public function clinic(Request $request): View|RedirectResponse
    {
        if (! session('install.ok')) {
            return redirect('/install');
        }

        if (! session('install.db')) {
            return redirect('/install/database');
        }

        return view('install.clinic', ['host' => $request->getHost()]);
    }

    public function install(Request $request, RunInstall $install): View|RedirectResponse
    {
        if (! session('install.ok') || ! session('install.db')) {
            return redirect('/install');
        }

        $data = $request->validate([
            'clinic_name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$/'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255'],
            'owner_password' => ['required', 'string', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        try {
            $result = $install->handle([...session('install.db'), ...$data], $request->getSchemeAndHttpHost());
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput($request->except('owner_password', 'owner_password_confirmation'))
                ->withErrors(['install' => 'The installation stopped: '.$e->getMessage().' Nothing was left half-done. Correct this and press Install again.']);
        }

        session()->flush();

        return view('install.done', [
            'loginUrl' => $request->getSchemeAndHttpHost().'/login',
            'domain' => $result['domain'],
            'passphrase' => $result['backup_passphrase'],
            'cron' => $this->cronLines(),
        ]);
    }

    /** @return list<string> the two cron lines, with the command-line PHP guessed from the common cPanel places */
    private function cronLines(): array
    {
        $version = PHP_MAJOR_VERSION.PHP_MINOR_VERSION;
        $php = 'php';

        foreach (["/opt/cpanel/ea-php{$version}/root/usr/bin/php", "/opt/alt/php{$version}/usr/bin/php"] as $path) {
            if (@is_file($path)) {
                $php = $path;

                break;
            }
        }

        $folder = base_path();

        return [
            "cd {$folder} && {$php} artisan schedule:run >/dev/null 2>&1",
            "cd {$folder} && {$php} artisan queue:work --stop-when-empty --max-time=50 >/dev/null 2>&1",
        ];
    }
}
