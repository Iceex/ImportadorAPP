<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Clientes extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'nombre',
        'apellido',
        'email',
        'pais',
        'import_id',
        'source_row',
    ];

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }
}
