<?php

declare(strict_types=1);

namespace App\Enums;

/** A nombre personal o anónima (anexo técnico del formulario). La anónima no guarda identidad. */
enum ModalidadPqrsd: string
{
    case PERSONAL = 'personal';
    case ANONIMA = 'anonima';
}
