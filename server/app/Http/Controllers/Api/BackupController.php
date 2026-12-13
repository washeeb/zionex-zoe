<?php

namespace App\Http\Controllers\Api;

use App\Domain\Backup\BackupCopies;
use App\Domain\Backup\Backups;
use App\Models\BackupDestination;
use App\Models\BackupRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZionEX\Platform\Audit\AuditLog;
use ZionEX\Platform\Backup\Destinations;

/**
 * Backups (part 12b): the list, "Back up now", "Check the newest" and downloading a backup (it stays encrypted, so a
 * copy on a PC or USB drive is safe). Restoring is done on the server (zoe:restore), never from a browser. Also the
 * places each backup is copied to (off-site copies, free in Zoe): their saved secrets are never sent back.
 */
final class BackupController
{
    use Concerns;

    public function index(Request $request, Backups $backups): JsonResponse
    {
        $this->must($request, 'backups.manage');
        $runs = BackupRun::query()->latest('started_at')->limit(30)->get();

        return response()->json(['setup' => $backups->setup(), 'runs' => $runs->map(fn (BackupRun $r) => [
            'id' => $r->id, 'file_name' => $r->file_name, 'status' => $r->status, 'started_by' => $r->started_by,
            'started_at' => $r->started_at?->toIso8601String(), 'finished_at' => $r->finished_at?->toIso8601String(), 'size_bytes' => $r->size_bytes,
            'error' => $r->error, 'verified_at' => $r->verified_at?->toIso8601String(), 'verify_result' => $r->verify_result, 'verify_ok' => $r->verify_ok,
            'on_server' => $r->status === 'ok' && is_file($backups->path($r)), 'copies' => $r->copies ?? [],
        ])->values(), 'destinations' => BackupDestination::query()->orderBy('name')->get()->map(fn (BackupDestination $d) => $this->destination($d))->values(),
            'types' => collect(Destinations::TYPES)->map(fn ($label, $type) => ['type' => $type, 'label' => $label,
                'fields' => collect(Destinations::FIELDS[$type])->map(fn ($f, $key) => ['key' => $key, 'label' => $f[0], 'secret' => $f[1]])->values()])->values()]);
    }

    /** Add a place: tested with a small file first. */
    public function destinationStore(Request $request, BackupCopies $copies): JsonResponse
    {
        $this->must($request, 'backups.manage');

        return response()->json($this->destination($copies->save($this->me($request), null, $this->destinationInput($request))), 201);
    }

    /** Change a place; an empty secret keeps the saved one. */
    public function destinationUpdate(Request $request, string $id, BackupCopies $copies): JsonResponse
    {
        $this->must($request, 'backups.manage');

        return response()->json($this->destination($copies->save($this->me($request), BackupDestination::query()->findOrFail($id), $this->destinationInput($request))));
    }

    /** Stop copying there (the copies already there stay). */
    public function destinationDestroy(Request $request, string $id, BackupCopies $copies): JsonResponse
    {
        $this->must($request, 'backups.manage');
        $copies->remove($this->me($request), BackupDestination::query()->findOrFail($id));

        return response()->json(['removed' => true]);
    }

    /** @return array<string, mixed> */
    private function destinationInput(Request $request): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:80'], 'type' => ['required', Rule::in(array_keys(Destinations::TYPES))],
            'keep' => ['required', 'integer', 'min:1', 'max:365'], 'is_active' => ['boolean'], 'config' => ['nullable', 'array'], 'config.*' => ['nullable', 'string', 'max:8000']],
            ['name.*' => 'Name the place, e.g. "USB drive" or "Backblaze".', 'type.*' => 'Choose the kind of place.', 'keep.*' => 'Keep 1 to 365 copies there.']);
    }

    /** A place for the page: its settings without the secrets (only whether each is set). @return array<string, mixed> */
    private function destination(BackupDestination $d): array
    {
        $config = (array) $d->config;
        $shown = [];
        foreach (Destinations::FIELDS[$d->type] ?? [] as $key => [, $secret]) {
            $shown[$key] = $secret ? (($config[$key] ?? '') !== '' ? '••••' : '') : (string) ($config[$key] ?? '');
        }

        return ['id' => $d->id, 'name' => $d->name, 'type' => $d->type, 'keep' => $d->keep, 'is_active' => $d->is_active, 'config' => $shown,
            'last_ok_at' => $d->last_ok_at?->toIso8601String(), 'last_error' => $d->last_error];
    }

    /** Back up now: answered at once, made after the answer (a large church takes minutes); the list shows it running. */
    public function store(Request $request, Backups $backups): JsonResponse
    {
        $this->must($request, 'backups.manage');
        $me = $this->me($request);
        $actor = $me->actor();
        dispatch(fn () => rescue(fn () => app(Backups::class)->run('Asked for by '.$me->name, $actor), report: false))->afterResponse();

        return response()->json(['started' => true], 202);
    }

    /** Check the newest: also after the answer, since the restore drill takes as long as a restore. */
    public function check(Request $request): JsonResponse
    {
        $this->must($request, 'backups.manage');
        abort_unless(BackupRun::query()->where('status', 'ok')->exists(), 422, 'There is no backup to check yet.');
        $actor = $this->me($request)->actor();
        dispatch(fn () => rescue(fn () => app(Backups::class)->checkLatest(true, $actor), report: false))->afterResponse();

        return response()->json(['started' => true], 202);
    }

    public function download(Request $request, string $id, Backups $backups, AuditLog $audit): BinaryFileResponse
    {
        $this->must($request, 'backups.manage');
        $run = BackupRun::query()->where('status', 'ok')->findOrFail($id);
        $file = $backups->path($run);
        abort_unless(is_file($file), 404, 'That backup is no longer on the server.');
        $audit->recordRef($this->me($request)->actor(), 'backup.downloaded', 'backup_run', $run->id, ['file' => $run->file_name]);

        return response()->download($file, $run->file_name, ['Content-Type' => 'application/octet-stream']);
    }
}
