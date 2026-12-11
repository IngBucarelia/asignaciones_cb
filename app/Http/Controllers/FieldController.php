<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class FieldController extends Controller
{
    public function supervisor(): View
    {
        return view('field.supervisor');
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
