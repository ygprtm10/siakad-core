<?php

namespace App\Policies\Admission;

use App\Enums\UserRole;
use App\Models\Admission\DocumentType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for admission document type configurations.
 */
class DocumentTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:DocumentType');
    }

    public function view(User $authUser, DocumentType $documentType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:DocumentType');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:DocumentType');
    }

    public function update(User $authUser, DocumentType $documentType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:DocumentType');
    }

    public function delete(User $authUser, DocumentType $documentType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:DocumentType');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:DocumentType');
    }
}
