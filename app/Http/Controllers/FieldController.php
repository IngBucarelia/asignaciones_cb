<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use Illuminate\Contracts\View\View;

class FieldController extends Controller
{
    public function supervisor(): View
    {
        $lotes = Lote::query()
            ->orderBy('id')
            ->pluck('numero')
            ->values()
            ->all();

        return view('field.supervisor', compact('lotes'));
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
