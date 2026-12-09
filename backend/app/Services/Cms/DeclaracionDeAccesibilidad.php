<?php

declare(strict_types=1);

namespace App\Services\Cms;

/**
 * El contenido con el que nace la declaración de accesibilidad en el CMS (F7.8).
 *
 * Son los textos que el sitio publicaba desde su código, sin las citas que no tenían respaldo en la norma y con el
 * compromiso de WCAG 2.2 AA (ADR-006) y el procedimiento de reclamación. Los datos de la entidad van como variables para que
 * no haya copias. Lo que solo puede salir de una auditoría queda declarado como pendiente: no se completa con supuestos.
 */
final class DeclaracionDeAccesibilidad
{
    private const PENDIENTE = 'Pendiente de auditoría. ';

    private const INTRODUCCION = <<<'HTML'
    <p>Esta Sede Electrónica es titularidad de la <strong>{entidad.nombre}</strong> (NIT {entidad.nit}), y se encuentra disponible en <strong>{entidad.sede}</strong>.</p>
    <p>La sede se rige por la <strong>Resolución 1519 de 2020</strong> del Ministerio de Tecnologías de la Información y las Comunicaciones, en su <strong>Anexo 1 — Accesibilidad web</strong>, y por las <strong>WCAG 2.1</strong>, nivel <strong>AA</strong>, exigible desde el 1 de enero de 2022 según el artículo 3 de esa resolución. La Entidad se compromete además con las <strong>WCAG 2.2</strong>, nivel <strong>AA</strong>.</p>
    <h2>Características de accesibilidad presentes</h2>
    <p>Las siguientes características son verificables en cualquier página de la sede, sin necesidad de herramientas especiales:</p>
    <ul>
    <li><strong>Salto al contenido principal.</strong> El primer enlace de cada página lleva directamente al contenido, sin recorrer la cabecera ni el menú.</li>
    <li><strong>Ajuste del tamaño de letra.</strong> La barra de accesibilidad permite aumentar o disminuir el tamaño del texto hasta cinco pasos, sin perder contenido.</li>
    <li><strong>Modo de alto contraste.</strong> Un modo de contraste reforzado, con fondo negro, texto blanco y foco amarillo visible.</li>
    <li><strong>Contenido servido en HTML.</strong> Las páginas se generan en el servidor: se pueden leer y navegar aunque el JavaScript no llegue a cargarse.</li>
    <li><strong>Estructura y navegación.</strong> Un solo encabezado de nivel 1 por página, jerarquía de encabezados sin saltos, regiones identificadas y navegación completa por teclado.</li>
    <li><strong>Formularios accesibles.</strong> Cada campo tiene su etiqueta asociada, mensajes de error descriptivos y el foco se mueve al primer campo inválido.</li>
    <li><strong>Cookies con consentimiento.</strong> El banner de cookies permite aceptar, rechazar o personalizar las categorías antes de activar cookies no esenciales.</li>
    </ul>
    <h2>Declaración de conformidad</h2>
    <p>La siguiente tabla presenta los elementos de la declaración de la Entidad y su estado en esta sede:</p>
    HTML;

    private const FILAS = [
        ['Entidad responsable', 'Completo. {entidad.nombre}, NIT {entidad.nit}'],
        ['Sede electrónica (URL)', 'Completo. {entidad.sede}'],
        ['Norma de referencia', 'Completo. Resolución 1519 de 2020 · WCAG 2.1 AA, con compromiso de WCAG 2.2 AA'],
        ['Fecha de evaluación', self::PENDIENTE.'Primera auditoría de accesibilidad pendiente de ejecución.'],
        ['Alcance (URLs o mapa del sitio)', self::PENDIENTE.'Se especificarán las páginas cubiertas por la evaluación.'],
        ['Herramientas utilizadas con versión', self::PENDIENTE.'Se especificarán las herramientas empleadas y sus versiones.'],
        ['Auditor', self::PENDIENTE.'Dependencia que realizó la auditoría.'],
        ['Estado de cumplimiento (completo o parcial)', self::PENDIENTE.'Se declarará si el cumplimiento es total o parcial, y qué secciones no cumplen y por qué.'],
        ['Criterios no aplicables y excepciones', self::PENDIENTE.'Se listarán los criterios WCAG que no resulten aplicables.'],
        ['Excepciones documentadas con mitigación', self::PENDIENTE.'Cada excepción irá acompañada de su medida de mitigación.'],
        ['Hallazgos pendientes con severidad, plan y fecha', self::PENDIENTE.'Se registrarán los hallazgos por corregir, su severidad y el plan.'],
        ['Limitaciones conocidas', self::PENDIENTE.'Se describirán las limitaciones que la auditoría identifique.'],
        ['Fecha de próxima revisión (máximo 12 meses)', self::PENDIENTE.'Se fijará dentro de los 12 meses siguientes a la evaluación.'],
    ];

    private const ESTADO_ACTUAL = 'Los campos pendientes se completarán cuando se ejecute la primera auditoría de accesibilidad. Esta sede no declara un nivel de conformidad verificado hasta que la auditoría esté ejecutada, firmada y publicada.';

    private const CRITERIOS = <<<'HTML'
    <h2>Estado por criterio del Anexo 1</h2>
    <p>Resultado de la última evaluación vigente de cada uno de los 32 criterios de la Resolución 1519 de 2020. Un criterio que no se ha evaluado aparece como «Sin evaluar»: esta sede no declara cumplimiento de lo que no se ha comprobado.</p>
    HTML;

    private const REPORTAR = <<<'HTML'
    <h2>Cómo reportar una barrera de accesibilidad</h2>
    <p>Si encuentra una barrera —un contenido que no puede leer, un control que no puede usar con el teclado o con un producto de apoyo, un texto con contraste insuficiente, una imagen sin descripción— repórtelo a la Entidad. Su aviso es lo que permite corregirla.</p>
    <h3>Canales de contacto</h3>
    HTML;

    private const RECLAMAR = <<<'HTML'
    <p>Para atenderlo hace falta saber <strong>qué página</strong> estaba usando, <strong>qué intentaba hacer</strong> y <strong>con qué</strong> lo hacía —navegador, producto de apoyo y versión—. Si la barrera impide usar un formulario, indíquelo también: es el caso que más urge resolver.</p>
    <h2>Procedimiento de reclamación</h2>
    <p>Puede presentar la barrera como petición, queja o reclamo (PQRSD) ante la Entidad. Si no obtiene respuesta, puede acudir a la Procuraduría General de la Nación.</p>
    HTML;

    /**
     * @return list<array{tipo: string, contenido: array<string, mixed>}> Los bloques de la página, en orden de lectura.
     */
    public static function bloques(): array
    {
        return [
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::INTRODUCCION]],
            ['tipo' => 'tabla', 'contenido' => ['leyenda' => 'Elementos de la declaración de conformidad', 'columnas' => ['Elemento', 'Estado'], 'filas' => self::FILAS]],
            ['tipo' => 'aviso', 'contenido' => ['tipo_aviso' => 'informacion', 'mensaje' => self::ESTADO_ACTUAL]],
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::CRITERIOS]],
            ['tipo' => 'criterios_accesibilidad', 'contenido' => []],
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::REPORTAR]],
            ['tipo' => 'contactos_entidad', 'contenido' => []],
            ['tipo' => 'texto_rico', 'contenido' => ['html' => self::RECLAMAR]],
            ['tipo' => 'enlace', 'contenido' => ['tipo_enlace' => 'interno', 'etiqueta' => 'Canales de atención y sedes', 'url' => '/atencion']],
            ['tipo' => 'enlace', 'contenido' => ['tipo_enlace' => 'interno', 'etiqueta' => 'Volver a la portada', 'url' => '/']],
        ];
    }
}
