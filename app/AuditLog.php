<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = ['*'];
    protected $casts = ['old_values'=>'array', 'new_values'=>'array'];

    public function getTable()
    {
        return config('audit.drivers.database.table', 'audits');
    }

    public function getConnectionName()
    {
        return config('audit.drivers.database.connection') ?: parent::getConnectionName();
    }
}
