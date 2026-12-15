<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Roles
        \App\Models\Role::create(['name' => 'admin']);
        \App\Models\Role::create(['name' => 'coordinator']);
        \App\Models\Role::create(['name' => 'evaluator']);
        \App\Models\Role::create(['name' => 'student']);

        // Categorías
        \App\Models\Category::create(['name' => 'Matemáticas']);
        \App\Models\Category::create(['name' => 'Química']);
        \App\Models\Category::create(['name' => 'Física']);

        // Usuario Admin de ejemplo
        \App\Models\User::create([
            'name' => 'Administrador',
            'email' => 'admin_service@nortenayarit.tecnm.mx',
            'password' => bcrypt('password'),
            'role_id' => 1,
        ]);

        // Usuario Evaluador de prueba
        \App\Models\User::create([
            'name' => 'Evaluador Prueba',
            'email' => 'evaluator_test@example.com',
            'password' => bcrypt('password'),
            'role_id' => 3,
        ]);

        // Reactivos del concurso
        $this->call(ReactivosSeeder::class);

        // Usuarios Demo Aislados en Sandbox (PLA-096)
        $this->call(UsuariosDemoSandboxSeeder::class);
    }
}
