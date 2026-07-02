<?php

namespace App\Observers;

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class FacultyObserver
{
    public function saved(Faculty $faculty): void
    {
        if (!$faculty->dean_email || !$faculty->dean_name) {
            return;
        }

        $user = $faculty->dean_user_id ? User::find($faculty->dean_user_id) : null;

        if (!$user) {
            $user = User::where('email', $faculty->dean_email)->first();
        }

        if ($user) {
            $user->update([
                'name' => $faculty->dean_name,
                'email' => $faculty->dean_email,
                'faculty_id' => $faculty->id,
                'is_active' => true,
            ]);
        } else {
            $user = User::create([
                'name' => $faculty->dean_name,
                'email' => $faculty->dean_email,
                'password' => Hash::make('12345678'),
                'role' => 'faculty',
                'faculty_id' => $faculty->id,
                'is_active' => true,
            ]);
        }

        if (!$user->hasRole('faculty')) {
            // Create the role on demand so a fresh DB never throws RoleDoesNotExist.
            $user->assignRole(Role::findOrCreate('faculty', 'web'));
        }

        if ($faculty->dean_user_id !== $user->id) {
            Faculty::withoutEvents(function () use ($faculty, $user) {
                $faculty->update(['dean_user_id' => $user->id]);
            });
        }
    }
}
