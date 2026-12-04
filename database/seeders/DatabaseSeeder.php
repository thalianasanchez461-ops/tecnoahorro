<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Usuario;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Insertar roles fijos respetando id_rol y descripcion (NOT NULL)
        DB::table('roles')->insertOrIgnore([
            [
                'id_rol' => 1,
                'nombre' => 'Administrador',
                'descripcion' => 'Administrador general del sistema TecnoAhorro',
            ],
            [
                'id_rol' => 2,
                'nombre' => 'Cliente',
                'descripcion' => 'Usuario cliente de gestión financiera personal',
            ],
        ]);

        // 2. Crear el Administrador Maestro con tus columnas reales
        Usuario::firstOrCreate(
            ['correo' => 'admin@tecnoahorro.com'],
            [
                'id_rol' => 1,
                'nombre' => 'Admin',
                'apellido' => 'TecnoAhorro',
                'contrasena' => Hash::make('Admin123$'),
                'estado' => true,
            ]
        );
    }
}