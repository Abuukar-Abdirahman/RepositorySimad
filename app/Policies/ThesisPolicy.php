<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Thesis;
use Illuminate\Auth\Access\HandlesAuthorization;

class ThesisPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Thesis');
    }

    public function view(AuthUser $authUser, Thesis $thesis): bool
    {
        return $authUser->can('View:Thesis');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Thesis');
    }

    public function update(AuthUser $authUser, Thesis $thesis): bool
    {
        return $authUser->can('Update:Thesis') && $this->ownsRecordDepartment($authUser, $thesis);
    }

    public function delete(AuthUser $authUser, Thesis $thesis): bool
    {
        return $authUser->can('Delete:Thesis') && $this->ownsRecordDepartment($authUser, $thesis);
    }

    /**
     * A department head can VIEW theses across their whole faculty, but may only
     * write (edit/delete) theses in their OWN department. Other roles are
     * unaffected — their scope is handled by the resource query / permissions.
     */
    protected function ownsRecordDepartment(AuthUser $authUser, Thesis $thesis): bool
    {
        if (! $authUser->hasRole('head')) {
            return true;
        }

        return $authUser->department_id !== null
            && $thesis->department_id === $authUser->department_id;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Thesis');
    }

    public function restore(AuthUser $authUser, Thesis $thesis): bool
    {
        return $authUser->can('Restore:Thesis') && $this->ownsRecordDepartment($authUser, $thesis);
    }

    public function forceDelete(AuthUser $authUser, Thesis $thesis): bool
    {
        return $authUser->can('ForceDelete:Thesis') && $this->ownsRecordDepartment($authUser, $thesis);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Thesis');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Thesis');
    }

    public function replicate(AuthUser $authUser, Thesis $thesis): bool
    {
        return $authUser->can('Replicate:Thesis') && $this->ownsRecordDepartment($authUser, $thesis);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Thesis');
    }

}