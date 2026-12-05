<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Carlos Mendoza',
            'email' => 'admin@empresa.com',
            'password' => Hash::make('password123'),
            'role' => 'ADMIN',
            'avatar' => 'CM',
        ]);

        $leader = User::create([
            'name' => 'Laura Gómez',
            'email' => 'laura.lider@empresa.com',
            'password' => Hash::make('password123'),
            'role' => 'LEADER',
            'avatar' => 'LG',
        ]);

        $dev = User::create([
            'name' => 'Andrés Silva',
            'email' => 'andres.dev@empresa.com',
            'password' => Hash::make('password123'),
            'role' => 'MEMBER',
            'avatar' => 'AS',
        ]);

        $qa = User::create([
            'name' => 'Sofía Castro',
            'email' => 'sofia.qa@empresa.com',
            'password' => Hash::make('password123'),
            'role' => 'MEMBER',
            'avatar' => 'SC',
        ]);

        $p1 = Project::create([
            'name' => 'Rediseño Portal E-Commerce',
            'description' => 'Migración de interfaz y optimización del checkout.',
            'leader_id' => $leader->id,
            'start_date' => '2026-10-01',
            'end_date' => '2026-12-30',
            'status' => 'ACTIVO',
        ]);
        $p1->members()->attach([$leader->id, $dev->id, $qa->id]);

        Task::create([
            'project_id' => $p1->id,
            'title' => 'Implementar pasarela de validación',
            'description' => 'Validar campos obligatorios en cliente y servidor.',
            'assignee_id' => $dev->id,
            'status' => 'EN_PROGRESO',
            'priority' => 'CRITICA',
            'due_date' => '2026-12-20',
        ]);

        Task::create([
            'project_id' => $p1->id,
            'title' => 'Pruebas de integración API',
            'description' => 'Verificar códigos HTTP 200, 403 y 422.',
            'assignee_id' => $qa->id,
            'status' => 'PENDIENTE',
            'priority' => 'ALTA',
            'due_date' => '2026-12-25',
        ]);
    }
}