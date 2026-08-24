<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessImport;
use App\Models\Import;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function index()
    {
        return view('clients.index');
    }

    public function imports(Request $request): JsonResponse
    {
        $imports = $request->user()
            ->imports()
            ->latest()
            ->paginate(10);

        return response()->json($imports);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'archivo' => ['required', 'file', 'mimes:csv,txt', 'max:51200'],
        ]);

        $path = $validated['archivo']->store('imports');

        $import = $request->user()->imports()->create([
            'archivo' => $path,
            'estado' => 'pending',
        ]);

        ProcessImport::dispatch($import->id);

        return response()->json([
            'message' => 'Importación enviada a la cola.',
            'import_id' => $import->id,
            'estado' => $import->estado,
        ], 202);
    }

    public function status(Request $request, Import $import): JsonResponse
    {
        $this->authorize('view', $import);

        return response()->json([
            'id' => $import->id,
            'status' => $import->estado,
            'total' => $import->filas,
            'processed' => $import->procesados,
            'successful' => $import->procesados,
            'failed' => $import->fallidos,
            'duplicates' => $import->duplicados,
        ]);
    }

    public function clients(Request $request, Import $import): JsonResponse
    {
        $this->authorize('view', $import);

        $search = trim((string) $request->query('search', ''));

        $query = \App\Models\Clientes::query()
            ->where('import_id', $import->id);

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('email', 'like', $search . '%')
                    ->orWhere('nombre', 'like', $search . '%')
                    ->orWhere('apellido', 'like', $search . '%')
                    ->orWhere('pais', 'like', $search . '%');
            });
        }

        return response()->json($query->orderBy('id')->paginate(25));
    }

}
