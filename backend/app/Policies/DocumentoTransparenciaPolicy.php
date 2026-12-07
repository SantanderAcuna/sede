<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DocumentoTransparencia;
use App\Models\User;

/** Documentos de transparencia: permisos del módulo `documentos`. */
final class DocumentoTransparenciaPolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'documentos';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, DocumentoTransparencia $documento): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, DocumentoTransparencia $documento): bool
    {
        return $this->puede($user, 'editar');
    }

    public function delete(User $user, DocumentoTransparencia $documento): bool
    {
        return $this->puede($user, 'eliminar');
    }
}
