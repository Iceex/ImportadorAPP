<?php

namespace Tests\Feature;

use App\Jobs\ProcessImport;
use App\Jobs\RetryFailedImport;
use App\Models\Clientes;
use App\Models\Import;
use App\Models\ImportFailedRow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_an_import_asynchronously(): void
    {
        Storage::fake('local');
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/imports', [
            'archivo' => UploadedFile::fake()->createWithContent(
                'contacts.csv',
                "email,name,lastname,country\njohn@example.com,John,Doe,Argentina\n",
            ),
        ]);

        $response->assertStatus(202)->assertJsonStructure(['import_id', 'estado']);
        $this->assertDatabaseHas('imports', [
            'user_id' => $user->id,
            'estado' => 'pending',
        ]);
        Queue::assertPushed(ProcessImport::class);
    }

    public function test_user_can_only_see_their_own_import(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $import = Import::factory()->for($owner)->create();

        $this->actingAs($otherUser)
            ->getJson("/api/imports/{$import->id}/status")
            ->assertForbidden();
    }

    public function test_import_job_processes_valid_invalid_and_duplicate_rows(): void
    {
        Storage::fake('local');
        $import = Import::factory()->create();

        Storage::disk('local')->put($import->archivo, implode("\n", [
            'email,name,lastname,country',
            'john@example.com,John,Doe,Argentina',
            'invalid-email,Robert,Smith,Argentina',
            'john@example.com,John,Doe,Uruguay',
            'jane@example.com,Jane,Doe,Chile',
        ]));

        (new ProcessImport($import->id))->handle();

        $import->refresh();

        $this->assertSame('completado', $import->estado);
        $this->assertSame(4, $import->filas);
        $this->assertSame(2, $import->procesados);
        $this->assertSame(1, $import->duplicados);
        $this->assertSame(1, $import->fallidos);
        $this->assertDatabaseCount('clientes', 2);
        $this->assertDatabaseHas('import_failed_rows', [
            'import_id' => $import->id,
            'row_number' => 3,
        ]);
    }

    public function test_retry_processes_only_pending_failed_rows(): void
    {
        $import = Import::factory()->create([
            'estado' => 'completado',
            'filas' => 2,
            'fallidos' => 1,
        ]);

        Clientes::create([
            'nombre' => 'John',
            'apellido' => 'Doe',
            'email' => 'john@example.com',
            'pais' => 'Argentina',
            'import_id' => $import->id,
            'source_row' => 2,
        ]);

        $failed = ImportFailedRow::create([
            'import_id' => $import->id,
            'row_number' => 3,
            'nombre' => 'Jane',
            'apellido' => 'Doe',
            'email' => 'jane@example.com',
            'pais' => 'Chile',
            'error' => 'Temporary error',
        ]);

        (new RetryFailedImport($import->id))->handle();

        $this->assertDatabaseHas('clientes', ['email' => 'john@example.com']);
        $this->assertDatabaseHas('clientes', ['email' => 'jane@example.com']);
        $this->assertDatabaseCount('clientes', 2);
        $this->assertNotNull($failed->refresh()->resolved_at);
    }

    public function test_clients_can_be_searched_by_prefix(): void
    {
        $user = User::factory()->create();
        $import = Import::factory()->for($user)->create();

        Clientes::create([
            'nombre' => 'John',
            'apellido' => 'Doe',
            'email' => 'john@example.com',
            'pais' => 'Argentina',
            'import_id' => $import->id,
            'source_row' => 2,
        ]);

        $this->actingAs($user)
            ->getJson("/api/imports/{$import->id}/clients?search=john")
            ->assertOk()
            ->assertJsonPath('data.0.email', 'john@example.com');
    }
}
