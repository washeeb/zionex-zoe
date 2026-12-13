<?php

namespace App\Domain\Backup;

use App\Models\BackupDestination;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;
use ZionEX\Platform\Audit\AuditLog;
use ZionEX\Platform\Backup\BackupException as EngineException;
use ZionEX\Platform\Backup\Destinations;

/**
 * Copies of each backup away from the server (owner 2026-12-13: free in Zoe, every type): a USB drive or second disk,
 * S3-compatible storage, Google Drive or another server by SFTP, with the platform's destinations. Each place keeps
 * its newest N copies. Settings are tested with a small file before they are saved, and work while the licence is
 * view only, as backups do.
 */
final class BackupCopies
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Add or change a place. $input: name, type, keep, is_active, config (an empty secret keeps the saved one).
     *
     * @param  array<string, mixed>  $input
     */
    public function save(User $by, ?BackupDestination $dest, array $input): BackupDestination
    {
        $dest ??= new BackupDestination;
        $type = (string) $input['type'];
        if (! isset(Destinations::FIELDS[$type])) {
            throw new BackupException('Choose the kind of place.');
        }
        if ($dest->exists && $dest->type !== $type) {
            $dest->config = []; // a different kind of place: start its settings afresh
        }
        $saved = $dest->exists ? (array) $dest->config : [];
        $config = [];
        foreach (Destinations::FIELDS[$type] as $key => [, $secret]) {
            $value = trim((string) ($input['config'][$key] ?? ''));
            $config[$key] = $secret && $value === '' ? (string) ($saved[$key] ?? '') : $value;
        }
        $active = (bool) ($input['is_active'] ?? true);
        if ($active) {
            try {
                Destinations::test($type, $config);
            } catch (EngineException $e) {
                throw new BackupException('Not saved, the test copy failed: '.$e->getMessage());
            } catch (Throwable $e) {
                throw new BackupException('Not saved, the test copy failed: '.Str::limit($e->getMessage(), 200));
            }
        }
        $dest->fill(['name' => trim((string) $input['name']), 'type' => $type, 'keep' => max(1, min(365, (int) ($input['keep'] ?? 14))), 'is_active' => $active]);
        $dest->config = $config;
        $new = ! $dest->exists;
        if (! $new) {
            $dest->version = (int) $dest->version + 1;
        }
        $changes = array_filter(['name' => $dest->isDirty('name') ? [$dest->getOriginal('name'), $dest->name] : null, 'type' => $dest->isDirty('type') ? [$dest->getOriginal('type'), $type] : null,
            'keep' => $dest->isDirty('keep') ? [$dest->getOriginal('keep'), $dest->keep] : null, 'is_active' => $dest->isDirty('is_active') ? [$dest->getOriginal('is_active'), $active] : null,
            'settings' => $dest->isDirty('config') ? [null, 'changed'] : null]);
        $dest->save();
        $this->audit->record($by->actor(), $new ? 'backup_destination.added' : 'backup_destination.changed', $dest, $changes);

        return $dest;
    }

    public function remove(User $by, BackupDestination $dest): void
    {
        $dest->delete();
        $this->audit->recordRef($by->actor(), 'backup_destination.removed', 'backup_destination', $dest->id, ['name' => [$dest->name, null], 'type' => [$dest->type, null]]);
    }

    /**
     * Copy a backup that was just made to every place that is switched on, keeping each place's newest N.
     *
     * @return list<array{id: string, name: string, ok: bool, error: ?string}>
     */
    public function copy(string $file, string $name): array
    {
        $results = [];
        foreach (BackupDestination::query()->where('is_active', true)->orderBy('name')->get() as $d) {
            try {
                Destinations::put($d->type, (array) $d->config, $file, $name);
                foreach (array_slice(Destinations::list($d->type, (array) $d->config), max(1, $d->keep)) as $old) {
                    Destinations::delete($d->type, (array) $d->config, $old);
                }
                $d->forceFill(['last_ok_at' => now(), 'last_error' => null])->save();
                $results[] = ['id' => $d->id, 'name' => $d->name, 'ok' => true, 'error' => null];
            } catch (Throwable $e) {
                $said = Str::limit($e->getMessage(), 250);
                $d->forceFill(['last_error' => $said])->save();
                $results[] = ['id' => $d->id, 'name' => $d->name, 'ok' => false, 'error' => $said];
            }
        }

        return $results;
    }
}
