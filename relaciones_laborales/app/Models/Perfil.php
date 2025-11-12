<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perfil extends Model
{
    protected $table = 'profile';

    protected $primaryKey = 'idprofile';

    public $timestamps = false;

    protected $fillable = [
        'mini',
        'nombre',
        'menu',
        'tablero',
        'idsistema',
        'idcia',
        'idstatus',
        'fechaalta',
        'idusuarioalta'
    ];
    
    public function cia()
    {
        return $this->belongsTo(Cia::class, 'idcia', 'idcia');
    }

    public function sistema()
    {
        return $this->belongsTo(Sistema::class, 'idsistema', 'idsistema');
    }
}
