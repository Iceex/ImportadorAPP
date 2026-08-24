<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Import extends Model
{
    use HasFactory;
    protected $fillable = [
        'archivo',
        'estado',
        'filas',
        'procesados',
        'fallidos',
        'duplicados',
        'user_id',
        'cursor_offset',
    ];

    protected function casts(): array
    {
        return [
            'cursor_offset' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function failedRows(): HasMany
    {
        return $this->hasMany(ImportFailedRow::class);
    }
}
