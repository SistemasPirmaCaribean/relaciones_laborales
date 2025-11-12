<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Auth\UsuarioController;
use Carbon\Carbon;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;

use App\Http\Controllers\UsuarioPerfilController;
///////////////////////////////////////////////////////////
////// Define Gates for role-based access control /////////
///////////////////////////////////////////////////////////

Gate::define('dashboard', fn($user) => $user->idrol == 1 || $user->idrol == 2);
Gate::define('accidentes', fn($user) => $user->idrol == 1);
Gate::define('usuarios', fn($user) => $user->idrol == 1 || $user->idrol == 2);
Gate::define('seguimiento', fn($user) => $user->idrol == 1 || $user->idrol == 2);

//////////////////////////////////////
////// Rutes web free access /////////
//////////////////////////////////////

Route::get('/', function () {
    return Inertia::render('auth/Login');
})->name('home');

// Login web route
Route::middleware('web')->post('/web/login', [UsuarioPerfilController::class, 'verificarUsuario'])
    ->name('login.web');

Route::post('/web/logout', function (Request $request) {
    // Revocar tokens API si existen
    if ($request->user()) {
        $request->user()->tokens()->delete();
    }

    // Cerrar sesión web usando el guard web
    Auth::guard('web')->logout(); // 🔹 Importante: especificar el guard web

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return response()->json(['message' => 'Sesión cerrada correctamente']);
});


/////////////////////////////////////////////
////// Rutes web restricted  access /////////
/////////////////////////////////////////////

Route::get('dashboard', fn() => Inertia::render('Dashboard'))
    ->middleware('auth:sanctum')
    ->name('dashboard');

Route::get('accidentes', fn() => Inertia::render('Accidents'))
    ->middleware('auth:sanctum')
    ->can('accidentes')
    ->name('accidentes');

Route::get('usuarios/profile', fn() => Inertia::render('User'))
    ->middleware('auth:sanctum')
    ->can('usuarios')
    ->name('usuarios');

Route::get('seguimiento', fn() => Inertia::render('Trackings'))
    ->middleware('auth:sanctum')
    ->can('seguimiento')
    ->name('seguimiento');




require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
