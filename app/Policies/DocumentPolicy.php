<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    private function canAccess(User $user, Document $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $document->uploaded_by === (int) $user->id) {
            return true;
        }

        // Same rule as Document::visibleTo, plus link documents opened directly.
        if (in_array($document->access_level, ['all_employees', 'link'], true)) {
            return true;
        }

        return $document->authorizedUsers()->where('users.id', $user->id)->exists();
    }

    public function view(User $user, Document $document): bool
    {
        return $this->canAccess($user, $document);
    }

    public function download(User $user, Document $document): bool
    {
        return $this->canAccess($user, $document);
    }

    // Anyone who can open a document may upload a new version of it.
    public function update(User $user, Document $document): bool
    {
        return $this->canAccess($user, $document);
    }

    // Changing who can see a document stays with its uploader and admins.
    public function share(User $user, Document $document): bool
    {
        return $user->isAdmin() || (int) $document->uploaded_by === (int) $user->id;
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Document $document): bool
    {
        return $user->isAdmin();
    }

    public function approve(User $user, Document $document): bool
    {
        return $user->isAdmin();
    }
}
