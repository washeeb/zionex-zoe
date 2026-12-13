<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** A place backups are copied to (this server only, never synced). Its settings and keys are encrypted with the server's key. */
class BackupDestination extends Model
{
    use HasUuids;

    protected $guarded = ['id', 'version'];

    protected $hidden = ['config'];

    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return ['config' => 'encrypted:array', 'is_active' => 'boolean', 'last_ok_at' => 'datetime', 'keep' => 'integer'];
    }

    /** Keys and passwords never reach the audit trail, only that the settings changed. @return list<string> */
    public function auditRedacted(): array
    {
        return ['config'];
    }
}
