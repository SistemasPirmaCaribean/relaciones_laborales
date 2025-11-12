<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuarioPerfil extends Model
{
    //
    protected $table = 'profileusuario';

    protected $primaryKey = 'idprofileusuario';

    public $timestamps = false;

    protected $fillable = [
        'idprofile',
        'idusuario',
        'idstatus',
        'fechaalta',
        'idusuarioalta'
    ];

    public function perfil()
    {
        return $this->belongsTo(Perfil::class, 'idprofile', 'idprofile');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'idusuario', 'idusuario');
    }
}
