<?php

namespace App\Observers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DepartmentObserver
{
    public function saved(Department $department): void
    {
        if (!$department->head_email || !$department->head_name) {
            return;
        }

        $user = $department->head_user_id ? User::find($department->head_user_id) : null;

        if (!$user) {
            $user = User::where('email', $department->head_email)->first();
        }

        if ($user) {
            $user->update([
                'name' => $department->head_name,
                'email' => $department->head_email,
                'department_id' => $department->id,
                'faculty_id' => $department->faculty_id,
                'is_active' => true,
            ]);
        } else {
            $user = User::create([
                'name' => $department->head_name,
                'email' => $department->head_email,
                'password' => Hash::make('12345678'),
                'role' => 'head',
                'department_id' => $department->id,
                'faculty_id' => $department->faculty_id,
                'is_active' => true,
            ]);
        }

        if (!$user->hasRole('head')) {
            // Create the role on demand so a fresh DB never throws RoleDoesNotExist.
            $user->assignRole(Role::findOrCreate('head', 'web'));
        }

        if ($department->head_user_id !== $user->id) {
            Department::withoutEvents(function () use ($department, $user) {
                $department->update(['head_user_id' => $user->id]);
            });
        }
    }
}
