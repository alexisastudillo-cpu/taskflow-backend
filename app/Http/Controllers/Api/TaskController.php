<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskHistory;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    private function formatTask(Task $t)
    {
        return [
            'id' => (string)$t->id,
            'projectId' => (string)$t->project_id,
            'title' => $t->title,
            'description' => $t->description ?? '',
            'assigneeId' => (string)$t->assignee_id,
            'status' => $t->status,
            'priority' => $t->priority,
            'dueDate' => $t->due_date,
            'createdAt' => $t->created_at->format('Y-m-d'),
        ];
    }

    public function index(Request $request)
    {
        $query = Task::query();

        if ($request->filled('projectId')) $query->where('project_id', $request->projectId);
        if ($request->filled('assigneeId')) $query->where('assignee_id', $request->assigneeId);
        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->boolean('overdue')) {
            $query->where('due_date', '<', now()->toDateString())->where('status', '!=', 'COMPLETADA');
        }

        return response()->json($query->latest()->get()->map(fn($t) => $this->formatTask($t)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'projectId' => 'required|exists:projects,id',
            'title' => 'required|string|min:3',
            'description' => 'nullable|string',
            'assigneeId' => 'required|exists:users,id',
            'status' => 'required|in:PENDIENTE,EN_PROGRESO,EN_REVISION,COMPLETADA',
            'priority' => 'required|in:BAJA,MEDIA,ALTA,CRITICA',
            'dueDate' => 'required|date',
        ]);

        $project = Project::findOrFail($data['projectId']);
        $user = $request->user();

        if ($user->role !== 'ADMIN' && $project->leader_id != $user->id) {
            return response()->json(['message' => 'Solo el administrador o líder del proyecto puede crear tareas'], 403);
        }

        if (!$project->members()->where('users.id', $data['assigneeId'])->exists()) {
            return response()->json(['message' => 'El usuario asignado no pertenece a este proyecto'], 422);
        }

        if ($data['dueDate'] < now()->toDateString()) {
            return response()->json(['message' => 'La fecha límite no puede ser anterior a hoy'], 422);
        }

        $task = Task::create([
            'project_id' => $data['projectId'],
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'assignee_id' => $data['assigneeId'],
            'status' => $data['status'],
            'priority' => $data['priority'],
            'due_date' => $data['dueDate'],
        ]);

        return response()->json($this->formatTask($task), 201);
    }

    public function update(Request $request, Task $task)
    {
        $project = $task->project;
        $user = $request->user();

        if ($user->role !== 'ADMIN' && $project->leader_id != $user->id) {
            return response()->json(['message' => 'No autorizado para editar esta tarea'], 403);
        }

        $data = $request->validate([
            'title' => 'required|string|min:3',
            'description' => 'nullable|string',
            'assigneeId' => 'required|exists:users,id',
            'status' => 'required|in:PENDIENTE,EN_PROGRESO,EN_REVISION,COMPLETADA',
            'priority' => 'required|in:BAJA,MEDIA,ALTA,CRITICA',
            'dueDate' => 'required|date',
        ]);

        if (!$project->members()->where('users.id', $data['assigneeId'])->exists()) {
            return response()->json(['message' => 'El usuario asignado no pertenece a este proyecto'], 422);
        }

        $oldStatus = $task->status;
        $task->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'assignee_id' => $data['assigneeId'],
            'status' => $data['status'],
            'priority' => $data['priority'],
            'due_date' => $data['dueDate'],
        ]);

        if ($oldStatus !== $task->status) {
            TaskHistory::create([
                'task_id' => $task->id,
                'changed_by' => $user->id,
                'old_status' => $oldStatus,
                'new_status' => $task->status,
            ]);
        }

        return response()->json($this->formatTask($task));
    }

    public function updateStatus(Request $request, Task $task)
    {
        $user = $request->user();
        $project = $task->project;

        $allowed = $user->role === 'ADMIN'
            || $project->leader_id == $user->id
            || $task->assignee_id == $user->id;

        if (!$allowed) {
            return response()->json(['message' => 'No tienes permiso para cambiar el estado de esta tarea'], 403);
        }

        $data = $request->validate([
            'status' => 'required|in:PENDIENTE,EN_PROGRESO,EN_REVISION,COMPLETADA',
        ]);

        $oldStatus = $task->status;
        $task->update(['status' => $data['status']]);

        if ($oldStatus !== $data['status']) {
            TaskHistory::create([
                'task_id' => $task->id,
                'changed_by' => $user->id,
                'old_status' => $oldStatus,
                'new_status' => $data['status'],
            ]);
        }

        return response()->json($this->formatTask($task));
    }

    public function destroy(Request $request, Task $task)
    {
        $user = $request->user();
        if ($user->role !== 'ADMIN' && $task->project->leader_id != $user->id) {
            return response()->json(['message' => 'No autorizado para eliminar tareas'], 403);
        }

        $task->delete();
        return response()->json(['message' => 'Tarea eliminada'], 200);
    }
}