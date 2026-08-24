<?php

namespace App\Jobs;

use App\Models\Clientes;
use App\Models\Import;
use App\Models\ImportFailedRow;
use App\Services\ContactValidator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(private readonly int $importId)
    {
    }
    public function handle(): void
    {
        $import = Import::findOrFail($this->importId);
        $import->update(['estado' => 'processing']);

        $stream = Storage::disk('local')->readStream($import->archivo);

        if ($stream === false) {
            throw new \RuntimeException('No se pudo abrir el archivo de importación.');
        }

        try {
            $offset = $import->cursor_offset;

            if ($offset > 0) {
                fseek($stream, $offset);
            } else {
                fgetcsv($stream); // Header.
            }

            $chunk = [];
            $rowNumber = $this->rowNumberFromCursor($import);

            while (($row = fgetcsv($stream)) !== false) {
                $rowNumber++;
                $chunk[] = [
                    'row_number' => $rowNumber,
                    'nombre' => trim($row[0] ?? ''),
                    'apellido' => trim($row[1] ?? ''),
                    'email' => trim($row[2] ?? ''),
                    'pais' => trim($row[3] ?? ''),
                ];

                if (count($chunk) >= 500) {
                    $this->processChunk($import->id, $chunk, ftell($stream));
                    $chunk = [];
                }
            }

            if ($chunk !== []) {
                $this->processChunk($import->id, $chunk, ftell($stream));
            }

            $import->update(['estado' => 'completado']);
        } finally {
            fclose($stream);
        }
    }

    private function processChunk(int $importId, array $rows, int|false $cursor): void
    {
        DB::transaction(function () use ($importId, $rows, $cursor): void {
            $emails = collect($rows)
                ->pluck('email')
                ->filter()
                ->unique()
                ->values();

            $existing = Clientes::query()
                ->whereIn('email', $emails)
                ->get(['email', 'import_id', 'source_row'])
                ->keyBy('email');

            $validRows = [];
            $failedRows = [];
            $duplicates = 0;

            foreach ($rows as $row) {
                $error = (new ContactValidator())->validate($row);

                if ($error !== null) {
                    $failedRows[] = $row + ['error' => $error];
                    continue;
                }

                $current = $existing->get($row['email']);

                if ($current !== null) {
                    if ((int) $current->import_id === $importId && (int) $current->source_row === $row['row_number']) {
                    } else {
                        $duplicates++;
                    }

                    continue;
                }

                $validRows[] = [
                    'nombre' => $row['nombre'],
                    'apellido' => $row['apellido'],
                    'email' => $row['email'],
                    'pais' => $row['pais'] ?: null,
                    'import_id' => $importId,
                    'source_row' => $row['row_number'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($validRows !== []) {
                Clientes::insertOrIgnore($validRows);
            }

            $insertedEmails = $validRows === []
                ? collect()
                : Clientes::query()
                    ->where('import_id', $importId)
                    ->whereIn('source_row', collect($validRows)->pluck('source_row'))
                    ->pluck('email');

            $successful = $insertedEmails->count();
            $raceDuplicates = count($validRows) - $successful;
            $duplicates += max(0, $raceDuplicates);

            foreach ($failedRows as $failed) {
                ImportFailedRow::updateOrCreate(
                    [
                        'import_id' => $importId,
                        'row_number' => $failed['row_number'],
                    ],
                    [
                        'nombre' => $failed['nombre'],
                        'apellido' => $failed['apellido'],
                        'email' => $failed['email'],
                        'pais' => $failed['pais'],
                        'error' => $failed['error'],
                        'resolved_at' => null,
                    ],
                );
            }

            $import = Import::lockForUpdate()->findOrFail($importId);
            $import->increment('filas', count($rows));
            $import->increment('procesados', max(0, $successful));
            $import->increment('duplicados', $duplicates);
            $import->increment('fallidos', count($failedRows));

            if ($cursor !== false) {
                $import->update(['cursor_offset' => $cursor]);
            }
        });
    }

    private function rowNumberFromCursor(Import $import): int
    {
        return (int) $import->filas;
    }

    public function failed(Throwable $exception): void
    {
        Import::whereKey($this->importId)->update(['estado' => 'fallido']);
    }
}
