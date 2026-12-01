<?php

namespace App\Actions\Jetstream;

use App\Models\User;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    /**
     * OpenDoctor no deja que un usuario borre su propia cuenta (ya-no-borra): pide la eliminación desde su perfil
     * (App\Http\Controllers\AccountDeletionRequestController) y un administrador la ejecuta.
     * Esto cierra cualquier camino que llegue hasta aquí, aunque alguien conozca la ruta.
     */
    public function delete(User $user): void
    {
        abort(403, 'Para eliminar tu cuenta envía una solicitud desde tu perfil.');
    }
}
