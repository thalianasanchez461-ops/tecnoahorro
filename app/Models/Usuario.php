<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    use Notifiable;

    // Nombre exacto de la tabla y su llave primaria en tu MySQL
    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';

    // Tu tabla usa 'fecha_registro' y no tiene created_at / updated_at
    public $timestamps = false;

    // Columnas exactas de tu tabla usuarios
    protected $fillable = [
        'id_rol',
        'nombre',
        'apellido',
        'correo',
        'contrasena',
        'telefono',
        'estado',
    ];

    protected $hidden = [
        'contrasena',
    ];

    // Indica a Laravel qué columna contiene la contraseña para el inicio de sesión
    public function getAuthPassword()
    {
        return $this->contrasena;
    }

    // DECISIÓN DE DISEÑO: id_rol = 1 (Admin), id_rol = 2 (Cliente)
    public function esAdmin()
    {
        return (int) $this->id_rol === 1;
    }

    public function esCliente()
    {
        return (int) $this->id_rol === 2;
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function gastos()
    {
        return $this->hasMany(Gasto::class, 'id_usuario', 'id_usuario');
    }
    public function ingresos()
    {
        return $this->hasMany(Ingreso::class, 'id_usuario', 'id_usuario');
    }
    public function metasAhorro()
    {
        return $this->hasMany(MetaAhorro::class, 'id_usuario', 'id_usuario');
    }
    public function presupuestos()
    {
        return $this->hasMany(Presupuesto::class, 'id_usuario', 'id_usuario');
    }

    public function deudas()
    {
        return $this->hasMany(Deuda::class, 'id_usuario', 'id_usuario');
    }
    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'id_usuario', 'id_usuario');
    }
}