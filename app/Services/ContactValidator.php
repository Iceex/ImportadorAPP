<?php

namespace App\Services;

class ContactValidator
{
    public function validate(array $row): ?string
    {
        if (($row['nombre'] ?? '') === '' || ($row['apellido'] ?? '') === '' || ($row['email'] ?? '') === '') {
            return 'Los campos nombre, apellido y email son obligatorios.';
        }

        if (!filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            return 'El email no tiene un formato válido.';
        }

        return null;
    }
}
