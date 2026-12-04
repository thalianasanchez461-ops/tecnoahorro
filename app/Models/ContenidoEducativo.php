<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContenidoEducativo extends Model
{
    protected $table = 'contenido_educativo';
    protected $primaryKey = 'id_contenido';
    public $timestamps = false;

    protected $fillable = [
        'id_administrador',
        'titulo',
        'descripcion',
        'tipo',
        'url',
        'categoria',
        'fecha_publicacion',
        'estado',
    ];

    protected $casts = [
        'estado' => 'boolean',
    ];
}