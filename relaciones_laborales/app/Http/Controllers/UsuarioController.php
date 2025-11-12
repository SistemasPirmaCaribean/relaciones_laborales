<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class UsuarioController extends Controller
{
    // Display a listing of the resource.
    public function index()
    {
        $usuarios = Usuario::all();
        return response()->json($usuarios);
    }
}
