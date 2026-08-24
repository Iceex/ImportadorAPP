<?php

namespace Database\Factories;

use App\Models\Import;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Import> */
class ImportFactory extends Factory
{
    protected $model = Import::class;

    public function definition(): array
    {
        return [
            'archivo' => 'imports/test.csv',
            'estado' => 'pending',
            'filas' => 0,
            'procesados' => 0,
            'fallidos' => 0,
            'duplicados' => 0,
            'cursor_offset' => 0,
            'user_id' => User::factory(),
        ];
    }
}
