<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $table = 'usuario';

    protected $primaryKey = 'idusuario';

    public $timestamps = false;

    protected $fillable = [
        'login',
        'nombre',
        'pswd',
        'ultimoacceso',
        'idstatus',
        'fechaalta',
        'fechamod',
        'fechapswd'
    ];

    protected $hidden = [
        'pswd',
    ];

    public function getAuthPassword()
    {
        return $this->pswd;
    }

    
}
