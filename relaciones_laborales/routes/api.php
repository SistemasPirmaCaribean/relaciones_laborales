<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\UsuarioPerfilController;

use App\Http\Controllers\CiaController;
use Carbon\Carbon;
Route::post('/login', [UsuarioPerfilController::class, 'verificarUsuario']);



// Route::post('/login', function (Request $request) {
//     $request->validate([
//         'login' => 'required|string|max:255',
//         'password' => 'required|string|max:255',
//     ]);

//     $usuario = \App\Models\Usuario::where('login', $request->login)->first();

//     if (!$usuario || !\Illuminate\Support\Facades\Hash::check($request->password, $usuario->password)) {
//         return response()->json(['message' => 'El usuario o la contraseña son incorrectos.', 'Contraseña' => $request->password], 401);
//     }

//     if ($usuario->idrol == 1) {
//         $abilities = ['*'];
//     } elseif ($usuario->idrol == 2) {
//         $abilities = ['read', 'create'];
//     } else {
//         $abilities = [];
//     }

//     $token = $usuario->createToken('api-token', $abilities, Carbon::now()->addHours(1))->plainTextToken;

//     $usuario->ultimo_acceso = Carbon::now();
//     $usuario->save();

//     return response()->json([
//         'message' => 'Bienvenido ' . $usuario->nombre,
//         'token' => $token,
//         'user' => [
//             'name' => $usuario->nombre,
//             'last_access' => $usuario->ultimo_acceso,
//             'login' => $usuario->login,
//             'idcia' => $usuario->idcia,
//         ]
//     ]);
// });

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::apiResource('usuarios', UsuarioController::class);
Route::apiResource('perfiles', PerfilController::class);
Route::apiResource('usuario-perfil', UsuarioPerfilController::class);


// Ruta para verificar usuario
Route::post('/verificar-usuario', [UsuarioPerfilController::class, 'verificarUsuario']);

// Rutas Get
Route::get('cias', [CiaController::class, 'index']);