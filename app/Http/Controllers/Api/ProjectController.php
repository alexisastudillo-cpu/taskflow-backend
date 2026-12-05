<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    private function formatProject(Project $p)
    {
        return [
            'id' => (string)$p->id,
            'name' => $p->name,
            'description' => $p->description,
            'leaderId' => (string)$p->leader_id,
            'startDate' => $p->start_date,
            'endDate' => $p->end_date,
            'status' => $p->status,
            'memberIds' => $p->memberIds,
        ];
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $projects = $user->role === 'ADMIN'
            ? Project::all()
            : Project::whereHas('members', fn($q) => $q->where('users.id', $user->id))->get();

        return response()->json($projects->map(fn($p) => $this->formatProject($p)));
    }

    public function store(Request $request)
    {
        if (!in_array($request->user()->role, ['ADMIN', 'LEADER'])) {
            return response()->json(['message' => 'No tienes permisos para crear proyectos'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|min:4',
            'description' => 'required|string',
            'leaderId' => 'required|exists:users,id',
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
            'status' => 'required|in:ACTIVO,PAUSADO,FINALIZADO',
        ]);

        $project = Project::create([
            'name' => $data['name'],
            'description' => $data['description'],
            'leader_id' => $data['leaderId'],
            'start_date' => $data['startDate'],
            'end_date' => $data['endDate'],
            'status' => $data['status'],
        ]);

        $project->members()->syncWithoutDetaching([$data['leaderId']]);

        return response()->json($this->formatProject($project), 201);
    }

    public function update(Request $request, Project $project)
    {
        $user = $request->user();
        if ($user->role !== 'ADMIN' && !($user->role === 'LEADER' && $project->leader_id == $user->id)) {
            return response()->json(['message' => 'No autorizado para editar este proyecto'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|min:4',
            'description' => 'required|string',
            'leaderId' => 'required|exists:users,id',
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
            'status' => 'required|in:ACTIVO,PAUSADO,FINALIZADO',
        ]);

        $project->update([
            'name' => $data['name'],
            'description' => $data['description'],
            'leader_id' => $data['leaderId'],
            'start_date' => $data['startDate'],
            'end_date' => $data['endDate'],
            'status' => $data['status'],
        ]);

        $project->members()->syncWithoutDetaching([$data['leaderId']]);

        return response()->json($this->formatProject($project));
    }

    public function addMember(Request $request, Project $project)
    {
        $user = $request->user();
        if ($user->role !== 'ADMIN' && $project->leader_id != $user->id) {
            return response()->json(['message' => 'Sin permisos para gestionar equipo'], 403);
        }

        $request->validate(['userId' => 'required|exists:users,id']);
        $project->members()->syncWithoutDetaching([$request->userId]);

        return response()->json($this->formatProject($project));
    }

    public function removeMember(Request $request, Project $project, $userId)
    {
        $user = $request->user();
        if ($user->role !== 'ADMIN' && $project->leader_id != $user->id) {
            return response()->json(['message' => 'Sin permisos para gestionar equipo'], 403);
        }

        $hasActiveTasks = $project->tasks()
            ->where('assignee_id', $userId)
            ->where('status', '!=', 'COMPLETADA')
            ->exists();

        if ($hasActiveTasks) {
            return response()->json([
                'message' => 'Regla de negocio: No se puede remover un integrante con tareas activas.'
            ], 422);
        }

        $project->members()->detach($userId);
        return response()->json($this->formatProject($project));
    }
}