<?php

namespace App\Http\Controllers;

use App\Models\Cortador;
use App\Models\Lote;
use Illuminate\Contracts\View\View;

class FieldController extends Controller
{
    public function supervisor(): View
    {
        $lotes = Lote::query()
            ->activos()
            ->orderBy('id')
            ->pluck('numero')
            ->values()
            ->all();

        $cortadores = Cortador::query()
            ->activos()
            ->orderBy('id')
            ->get(['cedula', 'nombre'])
            ->map(fn (Cortador $cortador) => [
                'cedula' => $cortador->cedula,
                'nombre' => $cortador->nombre,
            ])
            ->values()
            ->all();

        return view('field.supervisor', compact('lotes', 'cortadores'));
    }

    public function conductor(): View
    {
        return view('field.conductor');
    }

    public function bascula(): View
    {
        return view('field.bascula');
    }
}
