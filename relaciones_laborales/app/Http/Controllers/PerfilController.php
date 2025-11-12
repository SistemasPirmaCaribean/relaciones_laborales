<?php

namespace App\Http\Controllers;

use App\Models\Perfil;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    //
    public function __construct()
    {
        //
    }

    public function index()
    {
        //
        $perfiles = Perfil::all();
        return response()->json($perfiles);
    }
}
