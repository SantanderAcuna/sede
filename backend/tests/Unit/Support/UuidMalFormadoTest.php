<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Api\UuidMalFormado;
use Illuminate\Database\QueryException;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Solo un uuid con forma inválida se trata como «no existe»; cualquier otro error de base sigue siendo un error.
 */
final class UuidMalFormadoTest extends TestCase
{
    private function fallo(string $sqlstate, string $mensaje): QueryException
    {
        $previo = new PDOException($mensaje);
        $previo->errorInfo = [$sqlstate, 7, $mensaje];

        return new QueryException('pgsql', 'select * from t where uuid = ?', ['undefined'], $previo);
    }

    public function test_reconoce_un_uuid_con_forma_invalida(): void
    {
        $this->assertTrue(UuidMalFormado::es($this->fallo('22P02', 'ERROR: invalid input syntax for type uuid: "undefined"')));
    }

    public function test_no_toma_por_uuid_otro_texto_invalido(): void
    {
        $this->assertFalse(UuidMalFormado::es($this->fallo('22P02', 'ERROR: invalid input syntax for type integer: "abc"')));
    }

    public function test_no_toma_por_uuid_otros_errores_de_base(): void
    {
        $this->assertFalse(UuidMalFormado::es($this->fallo('23505', 'ERROR: duplicate key value violates unique constraint (type uuid)')));
        $this->assertFalse(UuidMalFormado::es($this->fallo('57014', 'ERROR: canceling statement due to statement timeout')));
    }
}
