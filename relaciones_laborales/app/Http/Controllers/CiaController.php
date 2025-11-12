<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CiaController extends Controller
{
    //
    public function index()
    {
        //
        $cias = \App\Models\Cia::all();
        return response()->json($cias);
    }
}
