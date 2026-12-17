<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Setup\EnvFile;
use App\Core\Setup\InstallState;
use App\Core\Setup\Requirements;
use App\Core\Tenancy\Clinic;
use Dotenv\Dotenv;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\TestCase;

/** The first-time web installer: only for a copy that is not installed yet, and only for whoever can write to the server. */
final class InstallerTest extends TestCase
{
    private string $folder;

    /** @var array<string, string> cookies kept between requests, as a browser does */
    private array $jar = [];

    private bool $uploaded = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/installer-'.uniqid());
        File::ensureDirectoryExists($this->folder);

        config(['dms.install' => [
            'lock' => $this->folder.'/installed.json',
            'progress' => $this->folder.'/progress.json',
            'code' => $this->folder.'/setup-code.txt',
            'key' => $this->folder.'/install-key',
            'tries' => $this->folder.'/tries.json',
            'env' => $this->folder.'/.env',
            'env_example' => base_path('.env.example'),
        ]]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    /** A copy that has just been uploaded: no application key, not installed. */
    private function fresh(string $code = 'my-secret-word'): void
    {
        $this->uploaded = true;
        config(['app.key' => '']);

        if ($code !== '') {
            file_put_contents($this->folder.'/setup-code.txt', $code);
        }
    }

    private function send(string $method, string $uri, array $data = [])
    {
        // Every real request starts a new process, with no key set by an earlier one.
        if ($this->uploaded && ! is_file($this->folder.'/installed.json')) {
            config(['app.key' => '']);
        }

        $response = $this->withUnencryptedCookies($this->jar)->{$method}($uri, $data);

        foreach ($response->headers->getCookies() as $cookie) {
            $this->jar[$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }

    public function test_an_installed_copy_never_shows_the_installer(): void
    {
        $this->get('/install')->assertNotFound();
        $this->get('/install/database')->assertNotFound();
        $this->post('/install/code', ['code' => 'anything-at-all'])->assertNotFound();
    }

    public function test_a_copy_set_up_by_hand_before_the_installer_existed_is_installed(): void
    {
        $state = app(InstallState::class);

        $this->assertFalse($state->completed());
        $this->assertFalse($state->needed(), 'A copy that already has an application key must not be sent to the installer.');
    }

    public function test_a_fresh_copy_sends_every_address_to_the_installer_and_shows_the_checks(): void
    {
        $this->fresh();

        $this->get('/login')->assertRedirect('/install');
        $this->get('/')->assertRedirect('/install');
        $this->get('/up')->assertOk();

        $this->send('get', '/install')
            ->assertOk()
            ->assertSee('Welcome')
            ->assertSee('PHP 8.3 or newer')
            ->assertSee('setup-code.txt');
    }

    public function test_the_setup_code_is_needed_and_wrong_tries_are_limited(): void
    {
        $this->fresh();
        $this->send('get', '/install');

        $this->send('post', '/install/code', ['code' => 'wrong-word-1'])->assertSessionHasErrors('code');
        $this->send('get', '/install/database')->assertRedirect('/install');

        $this->send('post', '/install/code', ['code' => 'my-secret-word'])->assertRedirect('/install/database');
        $this->send('get', '/install/database')->assertOk()->assertSee('Control database');
    }

    public function test_a_missing_or_short_setup_file_never_lets_anyone_in(): void
    {
        $this->fresh(code: '');
        $this->send('get', '/install')->assertSee('was not found yet');
        $this->send('post', '/install/code', ['code' => ''])->assertSessionHasErrors('code');

        file_put_contents($this->folder.'/setup-code.txt', 'short');
        $this->send('post', '/install/code', ['code' => 'short'])->assertSessionHasErrors('code');
    }

    public function test_after_five_wrong_tries_even_the_right_word_waits(): void
    {
        $this->fresh();
        $this->send('get', '/install');

        foreach (range(1, 5) as $i) {
            $this->send('post', '/install/code', ['code' => "wrong-{$i}-word"]);
        }

        $this->send('post', '/install/code', ['code' => 'my-secret-word'])
            ->assertSessionHasErrors(['code' => 'Too many wrong tries. Wait ten minutes and try again.']);
        $this->send('get', '/install/database')->assertRedirect('/install');
    }

    public function test_the_whole_installation_makes_the_clinic_writes_env_and_locks_the_installer(): void
    {
        $this->fresh();
        $control = $this->folder.'/control.sqlite';
        touch($control);

        $this->send('get', '/install');
        $this->send('post', '/install/code', ['code' => 'my-secret-word'])->assertRedirect('/install/database');
        $this->send('post', '/install/database', [
            'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => $control, 'db_user' => '', 'db_password' => '',
            'clinic_db' => '', 'clinic_db_user' => '', 'clinic_db_password' => '',
        ])->assertRedirect('/install/clinic');
        $this->send('get', '/install/clinic')->assertOk()->assertSee('Clinic and owner');

        $this->send('post', '/install/run', [
            'clinic_name' => 'Orio Diagnostic', 'domain' => 'orio.test', 'owner_name' => 'Owner',
            'owner_email' => 'Owner@Example.com', 'owner_password' => 'Sup3r-Secret-9', 'owner_password_confirmation' => 'Sup3r-Secret-9',
        ])->assertOk()->assertSee('Installed')->assertSee('schedule:run')->assertSee('Save the backup passphrase');

        $clinic = Clinic::sole();
        $this->assertSame('Orio Diagnostic', $clinic->name);
        $this->assertSame('orio.test', $clinic->domains()->sole()->domain);

        $env = Dotenv::parse((string) file_get_contents($this->folder.'/.env'));
        $this->assertSame('production', $env['APP_ENV']);
        $this->assertSame('false', $env['APP_DEBUG']);
        $this->assertStringStartsWith('base64:', $env['APP_KEY']);
        $this->assertSame(32, strlen($env['BACKUP_PASSPHRASE']));
        $this->assertSame('false', $env['DMS_PORTAL_UPDATES']);

        $this->assertFileExists($this->folder.'/installed.json');
        $this->assertFileDoesNotExist($this->folder.'/setup-code.txt');
        $this->assertFileDoesNotExist($this->folder.'/install-key');
        $this->assertFileDoesNotExist($this->folder.'/progress.json');

        // It is not there any more, and addresses no longer lead to it.
        config(['app.key' => $env['APP_KEY']]);
        $this->get('/install')->assertNotFound();
        $this->post('/install/run', [])->assertNotFound();
        $this->assertFalse(app(InstallState::class)->needed());
    }

    public function test_a_weak_owner_password_or_a_bad_address_is_refused_before_anything_is_made(): void
    {
        $this->fresh();
        $control = $this->folder.'/control.sqlite';
        touch($control);

        $this->send('get', '/install');
        $this->send('post', '/install/code', ['code' => 'my-secret-word']);
        $this->send('post', '/install/database', ['db_host' => 'localhost', 'db_port' => '3306', 'db_name' => $control]);

        $this->send('post', '/install/run', [
            'clinic_name' => 'X', 'domain' => 'bad domain!', 'owner_name' => 'Owner', 'owner_email' => 'not-an-email',
            'owner_password' => 'short', 'owner_password_confirmation' => 'other',
        ])->assertSessionHasErrors(['domain', 'owner_email', 'owner_password']);

        $this->assertFileDoesNotExist($this->folder.'/installed.json');
        $this->assertFileDoesNotExist($this->folder.'/.env');
        $this->assertFileDoesNotExist($this->folder.'/progress.json');
    }

    public function test_a_setting_that_cannot_be_written_stops_the_install_before_any_database_is_touched(): void
    {
        $this->fresh();
        $control = $this->folder.'/control.sqlite';
        touch($control);

        $this->send('get', '/install');
        $this->send('post', '/install/code', ['code' => 'my-secret-word']);
        $this->send('post', '/install/database', ['db_host' => 'localhost', 'db_port' => '3306', 'db_name' => $control, 'db_password' => "bad\npassword"]);

        $this->send('post', '/install/run', [
            'clinic_name' => 'Orio', 'domain' => 'orio.test', 'owner_name' => 'Owner', 'owner_email' => 'o@example.com',
            'owner_password' => 'Sup3r-Secret-9', 'owner_password_confirmation' => 'Sup3r-Secret-9',
        ])->assertSessionHasErrors('install');

        $this->assertFileDoesNotExist($this->folder.'/progress.json');
        $this->assertFileDoesNotExist($this->folder.'/.env');
        $this->assertSame(0, Clinic::count());
    }

    public function test_env_values_come_back_exactly_even_with_special_characters(): void
    {
        $file = new EnvFile($this->folder.'/.env', base_path('.env.example'));
        $tricky = ['DB_PASSWORD' => 'pa$$ w"o\'rd #1 \\ ${HOME}', 'APP_URL' => 'https://example.com', 'EMPTY' => ''];

        $file->write($tricky);
        $read = Dotenv::parse((string) file_get_contents($this->folder.'/.env'));

        $this->assertSame($tricky['DB_PASSWORD'], $read['DB_PASSWORD']);
        $this->assertSame('https://example.com', $read['APP_URL']);
        $this->assertSame('', $read['EMPTY']);

        // Writing again replaces a value and keeps the rest of the file.
        $file->write(['APP_URL' => 'https://other.example']);
        $text = (string) file_get_contents($this->folder.'/.env');
        $this->assertSame(1, substr_count($text, 'APP_URL='));
        $this->assertSame('https://other.example', Dotenv::parse($text)['APP_URL']);
        $this->assertSame($tricky['DB_PASSWORD'], Dotenv::parse($text)['DB_PASSWORD']);
        $this->assertStringContainsString('SMS_DRIVER=', $text, 'The rest of .env.example is kept.');
    }

    public function test_env_refuses_line_breaks_and_odd_names(): void
    {
        $file = new EnvFile($this->folder.'/.env', base_path('.env.example'));

        $this->expectException(InvalidArgumentException::class);
        $file->write(['DB_PASSWORD' => "one\nAPP_DEBUG=true"]);
    }

    public function test_env_refuses_odd_setting_names(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new EnvFile($this->folder.'/.env', base_path('.env.example')))->write(["APP_KEY\nX" => 'y']);
    }

    public function test_the_checks_cover_php_extensions_and_writable_folders(): void
    {
        $labels = collect(app(Requirements::class)->checks())->pluck('label')->implode(' | ');

        $this->assertStringContainsString('PHP 8.3 or newer', $labels);
        $this->assertStringContainsString('PHP extension: intl', $labels);
        $this->assertStringContainsString('PHP extension: dom', $labels);
        $this->assertStringContainsString('The storage folder', $labels);
        $this->assertStringContainsString('(for the .env file)', $labels);
        $this->assertTrue(app(Requirements::class)->passes());
    }
}
