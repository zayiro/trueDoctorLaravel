<?php

// publicaciones-panel: una publicación solo la gestiona el médico que la escribió.
namespace App\Policies;

use App\Models\Publication;
use App\Models\User;

final class PublicationPolicy
{
    public function manage(User $user, Publication $publication): bool
    {
        return $user->role === 'doctor'
            && $user->doctor !== null
            && (int) $publication->doctor_id === (int) $user->doctor->id;
    }
}
