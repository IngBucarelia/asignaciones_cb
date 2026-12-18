<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoteController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));

        $lotes = Lote::query()
            ->when($busqueda !== '', fn ($query) => $query->where('numero', 'like', '%'.$busqueda.'%'))
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.lotes.index', compact('lotes', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'numero' => ['required', 'string', 'max:50'],
        ]);

        $numero = trim($data['numero']);

        if ($numero === '') {
            throw ValidationException::withMessages([
                'numero' => 'Escriba un número de lote válido.',
            ]);
        }

        if (str_contains($numero, '|')) {
            throw ValidationException::withMessages([
                'numero' => 'El número de lote no puede contener el carácter "|".',
            ]);
        }

        $existente = Lote::query()->where('numero', $numero)->first();

        if ($existente) {
            if ($existente->activo) {
                throw ValidationException::withMessages([
                    'numero' => 'El lote '.$numero.' ya está activo en el catálogo.',
                ]);
            }

            $existente->activo = true;
            $existente->save();

            return redirect()
                ->route('admin.lotes.index')
                ->with('status', 'El lote '.$numero.' estaba inactivo y se reactivó correctamente.');
        }

        Lote::query()->create([
            'numero' => $numero,
            'activo' => true,
        ]);

        return redirect()
            ->route('admin.lotes.index')
            ->with('status', 'Lote '.$numero.' creado correctamente.');
    }

    /**
     * Activa o desactiva un lote. El registro nunca se elimina para conservar
     * la relación histórica con los registros de cosecha.
     */
    public function estado(Lote $lote): RedirectResponse
    {
        $lote->activo = ! $lote->activo;
        $lote->save();

        return back()->with(
            'status',
            $lote->activo
                ? 'Lote '.$lote->numero.' reactivado correctamente.'
                : 'Lote '.$lote->numero.' desactivado. Los registros históricos se conservan.'
        );
    }
}
