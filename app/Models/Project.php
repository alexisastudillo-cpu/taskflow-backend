<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = ['name', 'description', 'leader_id', 'start_date', 'end_date', 'status'];

    public function members()
    {
        return $this->belongsToMany(User::class, 'project_members');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function getMemberIdsAttribute()
    {
        return $this->members()->pluck('users.id')->map(fn($id) => (string)$id)->toArray();
    }
}