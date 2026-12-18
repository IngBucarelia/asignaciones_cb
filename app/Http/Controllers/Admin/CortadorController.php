<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cortador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CortadorController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));

        $cortadores = Cortador::query()
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($subconsulta) use ($busqueda) {
                    $subconsulta->where('cedula', 'like', '%'.$busqueda.'%')
                        ->orWhere('nombre', 'like', '%'.$busqueda.'%');
                });
            })
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.cortadores.index', compact('cortadores', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cedula' => ['required', 'string', 'max:30'],
            'nombre' => ['required', 'string', 'max:150'],
        ]);

        $cedula = trim($data['cedula']);
        $nombre = trim(preg_replace('/\s+/u', ' ', $data['nombre']) ?? $data['nombre']);

        if ($cedula === '' || preg_match('/^\d+$/', $cedula) !== 1) {
            throw ValidationException::withMessages([
                'cedula' => 'Escriba una cédula válida (solo números).',
            ]);
        }

        if ($nombre === '') {
            throw ValidationException::withMessages([
                'nombre' => 'Escriba el nombre del cortador.',
            ]);
        }

        $existente = Cortador::query()->where('cedula', $cedula)->first();

        if ($existente) {
            if ($existente->activo) {
                throw ValidationException::withMessages([
                    'cedula' => 'La cédula '.$cedula.' ya está activa en el catálogo.',
                ]);
            }

            $existente->nombre = $nombre;
            $existente->activo = true;
            $existente->save();

            return redirect()
                ->route('admin.cortadores.index')
                ->with('status', 'El cortador '.$cedula.' estaba inactivo y se reactivó con el nombre '.$nombre.'.');
        }

        Cortador::query()->create([
            'cedula' => $cedula,
            'nombre' => $nombre,
            'activo' => true,
        ]);

        return redirect()
            ->route('admin.cortadores.index')
            ->with('status', 'Cortador '.$cedula.' creado correctamente.');
    }

    /**
     * Activa o desactiva un cortador. El registro nunca se elimina para conservar
     * la relación histórica con los registros de cosecha.
     */
    public function estado(Cortador $cortador): RedirectResponse
    {
        $cortador->activo = ! $cortador->activo;
        $cortador->save();

        return back()->with(
            'status',
            $cortador->activo
                ? 'Cortador '.$cortador->cedula.' reactivado correctamente.'
                : 'Cortador '.$cortador->cedula.' desactivado. Los registros históricos se conservan.'
        );
    }
}
