<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cia extends Model
{
    //
    protected $table = 'cia';

    protected $primaryKey = 'idcia';

    public $timestamps = false;

    protected $fillable = [
        'idcia',
        'mini',
        'nombre',
        'rfc',
        'color',
        'idstatus',
        'fechaalta',
    ];
}
