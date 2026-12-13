<?php

use App\Domain\Backup\BackupException;
use App\Domain\Backup\Backups;
use App\Domain\Staff\StaffService;
use App\Models\BackupDestination;
use App\Models\BackupRun;
use App\Security\RoleCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

// Backups (part 12b, owner 2026-12-12: free): the platform's engine, the list, the commands and who may ask.

beforeEach(function () {
    $this->tmp = sys_get_temp_dir().'/zoe-backup-test-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($this->tmp.'/backups');
    config(['backup.passphrase' => 'correct horse battery staple', 'backup.local_dir' => $this->tmp.'/backups', 'backup.keep_local' => 2,
        'backup.pg_bin' => env('BACKUP_PG_BIN', PHP_OS_FAMILY === 'Windows' ? 'C:\Program Files\PostgreSQL\17\bin' : '')]);
});

afterEach(fn () => File::deleteDirectory($this->tmp));

it('counts only tables that exist', function () {
    foreach (Backups::COUNTED as $table) {
        expect(Schema::hasTable($table))->toBeTrue("{$table} is counted but does not exist");
    }
});

it('makes a real encrypted backup, keeps the newest, checks it with a restore drill, and writes each to the audit trail', function () {
    [$church] = withOwner();
    $backups = app(Backups::class);
    $first = $backups->run('Test');
    expect($first->status)->toBe('ok')->and($first->size_bytes)->toBeGreaterThan(1000)
        ->and(file_get_contents($backups->path($first), length: 8))->toBe("SYNBAK1\n")
        ->and($first->file_name)->toStartWith('zionex-zoe-');
    $this->travel(1)->seconds();
    $backups->run('Test');
    $this->travel(1)->seconds();
    $third = $backups->run('Test');
    expect(glob($this->tmp.'/backups/*.synbak'))->toHaveCount(2) // keep_local
        ->and(is_file($backups->path($first)))->toBeFalse()
        ->and(glob($this->tmp.'/backups/work-*'))->toBeEmpty();

    $checked = $backups->checkLatest();
    expect($checked->id)->toBe($third->id)->and($checked->verify_ok)->toBeTrue()->and($checked->verify_result)->toContain('Restore drill passed');
    expect(DB::table('audit_events')->where('action', 'backup.made')->count())->toBe(3)
        ->and(DB::table('audit_events')->where('action', 'backup.checked')->value('tenant_id'))->toBe($church->id);

    config(['backup.passphrase' => 'another passphrase here']);
    expect($backups->checkLatest(false)->verify_result)->toContain('wrong passphrase');
});

it('names two backups made in the same second apart', function () {
    withOwner();
    $this->travelTo(now()->startOfSecond());
    $first = app(Backups::class)->run('First');
    $second = app(Backups::class)->run('Second');
    expect($second->file_name)->not->toBe($first->file_name)->toEndWith('-2.synbak')
        ->and($second->status)->toBe('ok');
});

it('says what to do without a passphrase, and records the failed run', function () {
    withOwner();
    config(['backup.passphrase' => '']);
    expect(fn () => app(Backups::class)->run('Test'))->toThrow(BackupException::class, 'zoe:backup:key');
    expect(BackupRun::query()->value('status'))->toBe('failed')
        ->and(DB::table('audit_events')->where('action', 'backup.failed')->count())->toBe(1);
});

it('lets backup managers list, start, check and download backups, and nobody else', function () {
    [$church, $owner] = withOwner();
    $it = app(StaffService::class)->add($owner, 'IT Person', 'it@example.test', 'It-password-12', 'it_admin', $church->headOffice());
    $pastor = app(StaffService::class)->add($owner, 'Pastor', 'pastor@example.test', 'Pastor-password-1', 'pastor', $church->headOffice());
    expect(array_key_exists('backups.manage', RoleCatalog::built()))->toBeTrue();

    $this->actingAs($pastor)->getJson('/api/backups')->assertForbidden();
    $this->actingAs($pastor)->postJson('/api/backups')->assertForbidden();
    $this->actingAs($it)->postJson('/api/backups/check')->assertUnprocessable();

    // Made after the answer. (In a test every later request runs it again, as they share one app; keep them all here.)
    config(['backup.keep_local' => 20]);
    $this->actingAs($it)->postJson('/api/backups')->assertStatus(202);
    $run = BackupRun::query()->sole();
    expect($run->status)->toBe('ok')->and($run->started_by)->toBe('Asked for by IT Person');

    $list = $this->actingAs($it)->getJson('/api/backups')->assertOk();
    $list->assertJsonPath('setup.passphrase_set', true)->assertJsonPath('runs.0.on_server', true);
    expect($list->json('setup.tools'))->toContain('pg_dump');

    $this->actingAs($pastor)->get("/api/backups/{$run->id}/download")->assertForbidden();
    $download = $this->actingAs($it)->get("/api/backups/{$run->id}/download")->assertOk();
    expect($download->headers->get('content-disposition'))->toContain($run->file_name)
        ->and(DB::table('audit_events')->where('action', 'backup.downloaded')->count())->toBe(1);

    $this->actingAs($owner)->postJson('/api/backups/check')->assertStatus(202);
    expect(BackupRun::query()->whereNotNull('verified_at')->value('verify_ok'))->toBeTrue();
});

it('makes the passphrase and the audit key once, and never changes them', function () {
    $env = $this->tmp.'/env';
    File::ensureDirectoryExists($env);
    file_put_contents($env.'/.env', "APP_NAME=Zoe\nBACKUP_PASSPHRASE=\n");
    app()->useEnvironmentPath($env);

    $this->artisan('zoe:backup:key')->expectsOutputToContain('write it down')->assertSuccessful();
    $this->artisan('zoe:audit-key')->expectsOutputToContain('Audit trail key made')->assertSuccessful();
    $first = file_get_contents($env.'/.env');
    expect($first)->toMatch('/^BACKUP_PASSPHRASE=[a-z0-9]{5}(-[a-z0-9]{5}){5}$/m')->toMatch('/^ZIONEX_AUDIT_KEY=[0-9a-f]{64}$/m')->toContain('APP_NAME=Zoe');

    $this->artisan('zoe:backup:key')->expectsOutputToContain('already set')->assertSuccessful();
    $this->artisan('zoe:audit-key')->expectsOutputToContain('already set')->assertSuccessful();
    expect(file_get_contents($env.'/.env'))->toBe($first);
});

it('makes a backup from the command line, and checks it', function () {
    withOwner();
    $this->artisan('zoe:backup', ['--by' => 'Before the update'])->expectsOutputToContain('Backup made: ')->assertSuccessful();
    expect(BackupRun::query()->value('started_by'))->toBe('Before the update');
    $this->artisan('zoe:backup', ['--check' => true, '--no-drill' => true])->expectsOutputToContain('Reads back')->assertSuccessful();
});

it('copies each backup to the places set up, keeps their newest, and says which copy failed', function () {
    [$church, $owner] = withOwner();
    $usb = $this->tmp.'/usb';
    File::ensureDirectoryExists($usb);
    $pastor = app(StaffService::class)->add($owner, 'Pastor', 'pastor@example.test', 'Pastor-password-1', 'pastor', $church->headOffice());
    $this->actingAs($pastor)->postJson('/api/backups/destinations', ['name' => 'USB', 'type' => 'folder', 'keep' => 2, 'config' => ['path' => $usb]])->assertForbidden();

    // A place that cannot be written is not saved; the test copy says why.
    $this->actingAs($owner)->postJson('/api/backups/destinations', ['name' => 'USB', 'type' => 'folder', 'keep' => 2, 'config' => ['path' => $this->tmp.'/not-plugged-in']])
        ->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'test copy failed') && str_contains($m, 'USB drive'));
    $id = $this->actingAs($owner)->postJson('/api/backups/destinations', ['name' => 'USB drive', 'type' => 'folder', 'keep' => 2, 'config' => ['path' => $usb]])
        ->assertCreated()->json('id');
    expect(glob($usb.'/*'))->toBeEmpty(); // the test file was removed
    // S3 settings are kept encrypted, and the secret is never sent back to the page.
    $s3 = BackupDestination::query()->create(['name' => 'Cloud', 'type' => 's3', 'keep' => 5, 'is_active' => true,
        'config' => ['endpoint' => 'https://s3.example.test', 'region' => 'x', 'bucket' => 'b', 'prefix' => '', 'key' => 'AKID', 'secret' => 'very-secret-key']]);
    expect(DB::table('backup_destinations')->where('id', $s3->id)->value('config'))->not->toContain('very-secret-key');
    Http::fake(['s3.example.test/*' => Http::response('<Error><Message>Access Denied</Message></Error>', 403)]);

    $backups = app(Backups::class);
    foreach ([1, 2, 3] as $i) {
        $run = $backups->run('Test');
        $this->travel(1)->seconds();
    }
    expect($run->status)->toBe('ok')->and(collect($run->copies)->firstWhere('name', 'USB drive')['ok'])->toBeTrue()
        ->and(collect($run->copies)->firstWhere('name', 'Cloud')['ok'])->toBeFalse()
        ->and($run->error)->toContain('Not copied to Cloud')->toContain('Access Denied')
        ->and(glob($usb.'/*.synbak'))->toHaveCount(2)
        ->and(is_file($usb.'/'.$run->file_name))->toBeTrue();

    $list = $this->actingAs($owner)->getJson('/api/backups')->assertOk();
    $cloud = collect($list->json('destinations'))->firstWhere('name', 'Cloud');
    expect($cloud['config']['secret'])->toBe('••••')->and($cloud['config']['key'])->toBe('AKID')->and($cloud['last_error'])->toContain('Access Denied')
        ->and(json_encode($list->json()))->not->toContain('very-secret-key')
        ->and(collect($list->json('types'))->pluck('type')->all())->toBe(['folder', 's3', 'gdrive', 'sftp']);

    // Changing a place with the secret left empty keeps the saved one; switched off, it is not tested or copied to.
    $this->actingAs($owner)->putJson("/api/backups/destinations/{$s3->id}", ['name' => 'Cloud', 'type' => 's3', 'keep' => 5, 'is_active' => false,
        'config' => ['endpoint' => 'https://s3.example.test', 'region' => 'x', 'bucket' => 'b', 'key' => 'AKID', 'secret' => '']])->assertOk();
    expect($s3->fresh()->config['secret'])->toBe('very-secret-key')->and($backups->run('Test')->copies)->toHaveCount(1);

    $this->actingAs($owner)->deleteJson("/api/backups/destinations/{$id}")->assertOk();
    expect(BackupDestination::query()->count())->toBe(1)
        ->and(DB::table('audit_events')->where('action', 'like', 'backup_destination.%')->pluck('action')->sort()->values()->all())->toBe(['backup_destination.added', 'backup_destination.changed', 'backup_destination.removed'])
        ->and(DB::table('audit_events')->where('action', 'like', 'backup_destination.%')->pluck('changes')->implode(' '))->not->toContain('very-secret-key')->not->toContain($usb);
});
