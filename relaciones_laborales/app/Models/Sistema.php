<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sistema extends Model
{
    //
    protected $table = 'sistema';

    protected $primaryKey = 'idsistema';

    public $timestamps = false;

    protected $fillable = [
        'mini',
        'nombre',
        'idstatus',
        'fechaalta',
    ];

}
