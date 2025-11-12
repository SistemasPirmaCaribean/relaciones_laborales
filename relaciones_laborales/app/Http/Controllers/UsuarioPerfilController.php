<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\UsuarioPerfil;
use Carbon\Carbon;

class UsuarioPerfilController extends Controller
{
    //
    public function index()
    {
        //
        $usuarioPerfiles = \App\Models\UsuarioPerfil::with(['usuario', 'perfil.cia', 'perfil.sistema'])->get();
        return response()->json($usuarioPerfiles);
    }

    // Funcion de verifica usuario login
    public function verificarUsuario(Request $request)
    {
        $usuario = $request->input('usuario');
        $contrasenia = hash("SHA256", $request->input('contrasenia'));
        $idcia = $request->input('idcia');

        $usuarioPerfil = UsuarioPerfil::whereHas('usuario', function ($query) use ($usuario, $contrasenia) {
            $query->where('login', $usuario)
                ->where('pswd', $contrasenia)
                ->where('idstatus', 1);
        })
            ->whereHas('perfil', function ($query) use ($idcia) {
                $query->where('idcia', $idcia)
                    ->where('idsistema', 6)
                    ->where('idstatus', 67);
            })
            ->where('idstatus', 1)
            ->with(['usuario', 'perfil.cia', 'perfil.sistema'])
            ->first();

        if (!$usuarioPerfil) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales inválidas o usuario no autorizado.'
            ], 401);
        }

        // ✅ Iniciar sesión con el usuario real
        Auth::login($usuarioPerfil->usuario);

        $token = $usuarioPerfil->usuario->createToken('api-token', ['*'], Carbon::now()->addDays(7))->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'data' => $usuarioPerfil,
            'token' => $token
        ]);
    }

}
