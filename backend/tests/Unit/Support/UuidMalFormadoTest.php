<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Api\UuidMalFormado;
use Illuminate\Database\QueryException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /**
     * El servidor de base de datos traduce sus mensajes según `lc_messages`: con `es_CO.UTF-8` el texto ya no contiene
     * «type uuid». Reconocer el caso por el idioma inglés dejaba esas bases devolviendo 500 en vez de 404.
     *
     * @return array<string, array{string}>
     */
    public static function mensajesTraducidos(): array
    {
        return [
            'español' => ['ERROR:  la sintaxis de entrada no es válida para tipo uuid: «undefined»'],
            'portugués' => ['ERRO:  sintaxe de entrada é inválida para tipo uuid: "undefined"'],
            'alemán' => ['FEHLER:  ungültige Eingabesyntax für Typ uuid: »undefined«'],
            'francés' => ['ERREUR:  syntaxe en entrée invalide pour le type uuid : « undefined »'],
        ];
    }

    #[DataProvider('mensajesTraducidos')]
    public function test_reconoce_un_uuid_con_forma_invalida_en_cualquier_idioma_del_servidor(string $mensaje): void
    {
        $this->assertTrue(UuidMalFormado::es($this->fallo('22P02', $mensaje)));
    }

    public function test_no_toma_por_uuid_otro_texto_invalido_aunque_el_valor_diga_uuid(): void
    {
        $this->assertFalse(UuidMalFormado::es($this->fallo('22P02', 'ERROR:  la sintaxis de entrada no es válida para tipo integer: «uuid»')));
        $this->assertFalse(UuidMalFormado::es($this->fallo('22P02', 'ERROR: invalid input syntax for type integer: "uuid"')));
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
