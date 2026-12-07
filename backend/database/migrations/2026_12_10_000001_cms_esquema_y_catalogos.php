<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Esquema `cms`, funciones comunes y los catálogos con su siembra.
 *
 * El DDL es el del paquete de elicitación (`04_BD_PostgreSQL18`), verificado con `cms_smoke.sql` (31 aserciones).
 * Se conserva tal cual para no divergir de la especificación: reglas de la base de datos (árbol sin ciclos,
 * portada única, una versión publicada por página e idioma, versiones inmutables) viven en disparadores.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        -- Una sola copia del esquema: migrate:fresh solo limpia public, así que se parte de cero.
        DROP SCHEMA IF EXISTS cms CASCADE;
        CREATE SCHEMA cms;

        -- Funciones comunes que los disparadores de las tablas del CMS reutilizan.
        CREATE OR REPLACE FUNCTION public.set_updated_at() RETURNS trigger LANGUAGE plpgsql AS $$
        BEGIN
            NEW.updated_at := now();
            RETURN NEW;
        END $$;

        CREATE OR REPLACE FUNCTION public.bloquear_borrado_publicado() RETURNS trigger LANGUAGE plpgsql AS $$
        BEGIN
            -- Res. MinTIC 1519/2020 art. 5: los sujetos obligados no podrán eliminar información publicada.
            RAISE EXCEPTION 'La información publicada no se elimina (Res. 1519/2020 art. 5): use retirado_en en %.%', TG_TABLE_SCHEMA, TG_TABLE_NAME
                USING ERRCODE = 'restrict_violation';
        END $$;

        CREATE OR REPLACE FUNCTION public.solo_insercion() RETURNS trigger LANGUAGE plpgsql AS $$
        BEGIN
            RAISE EXCEPTION '% es de solo inserción: no admite %', TG_TABLE_NAME, TG_OP USING ERRCODE = 'restrict_violation';
        END $$;

        -- Tablas
        CREATE TABLE cms.categoria_noticia (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.estado_contenido (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.formato_dato (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.idioma (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.region (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.rol_editorial (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_aviso (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_bloque (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_campo (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_contacto (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_dato_entidad (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_enlace (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_medio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_pagina (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_redireccion (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.tipo_sitio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.ubicacion_menu (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        CREATE TABLE cms.ubicacion_pie (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "codigo" varchar(40) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "descripcion" text,
            "orden" smallint NOT NULL DEFAULT 0,
            "esta_activo" boolean NOT NULL DEFAULT true,
            "fuente_legal" varchar(300)
        );

        -- Siembra de catálogos
        INSERT INTO cms.tipo_sitio(codigo,nombre,orden,fuente_legal) VALUES ('principal','Sitio principal de la entidad',1,'Decreto Ley 2106/2019 art. 14 (una sede, múltiples micrositios); Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_sitio(codigo,nombre,orden,fuente_legal) VALUES ('micrositio','Micrositio de dependencia o alcaldía local',2,'Decreto Ley 2106/2019 art. 14 (una sede, múltiples micrositios); Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_sitio(codigo,nombre,orden,fuente_legal) VALUES ('transversal','Sitio transversal (programa o campaña)',3,'Decreto Ley 2106/2019 art. 14 (una sede, múltiples micrositios); Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.idioma(codigo,nombre,orden,fuente_legal) VALUES ('es-CO','Español (Colombia)',1,'Ley 1712/2014 art. 9; Res.1519/2020 Anexo 2 §2.1; Decreto 1081/2015') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.idioma(codigo,nombre,orden,fuente_legal) VALUES ('es','Español',2,'Ley 1712/2014 art. 9; Res.1519/2020 Anexo 2 §2.1; Decreto 1081/2015') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.idioma(codigo,nombre,orden,fuente_legal) VALUES ('en-US','Inglés (Estados Unidos)',3,'Ley 1712/2014 art. 9; Res.1519/2020 Anexo 2 §2.1; Decreto 1081/2015') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.idioma(codigo,nombre,orden,fuente_legal) VALUES ('pt-BR','Portugués (Brasil)',4,'Ley 1712/2014 art. 9; Res.1519/2020 Anexo 2 §2.1; Decreto 1081/2015') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('inicio','Portada del sitio',1,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('seccion','Sección de primer nivel',2,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('subseccion','Subsección',3,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('transparencia','Sección de Transparencia y acceso a la información',4,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('atencion','Atención y servicios a la ciudadanía',5,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('participa','Menú Participa',6,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('tramite','Ficha de trámite o servicio',7,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('noticia','Noticia',8,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('normativa','Normativa y proyectos normativos',9,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('contratacion','Contratación',10,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('datos_abiertos','Datos abiertos',11,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('informacion_entidad','Información de la entidad',12,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('grupo_especifico','Información para grupos específicos',13,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('legal','Términos, privacidad y políticas',14,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('contacto','Contacto y directorio',15,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('mapa_sitio','Mapa del sitio',16,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('accesibilidad','Declaración de accesibilidad',17,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_pagina(codigo,nombre,orden,fuente_legal) VALUES ('error','Página de error',18,'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('hero','Portada o hero con imagen y llamado a la acción',1,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('texto_rico','Texto enriquecido con estructura semántica',2,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('imagen','Imagen con texto alternativo',3,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('video','Video con subtítulos, audiodescripción y guion',4,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('galeria','Galería de imágenes',5,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('enlace','Enlace o botón de acción',6,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('acordeon','Acordeón de preguntas o secciones',7,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('lista','Listado dinámico de contenidos',8,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('aviso','Aviso o alerta con vigencia',9,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('documento','Documento descargable con metadatos',10,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('formulario','Formulario configurable',11,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('separador','Separador visual sin contenido semántico',12,'Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.region(codigo,nombre,orden,fuente_legal) VALUES ('hero','Franja de portada',1,'Res.1519/2020 Anexo 1 CC8, CC10, CC11, CC14; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.region(codigo,nombre,orden,fuente_legal) VALUES ('superior','Franja superior de la página',2,'Res.1519/2020 Anexo 1 CC8, CC10, CC11, CC14; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.region(codigo,nombre,orden,fuente_legal) VALUES ('principal','Contenido principal',3,'Res.1519/2020 Anexo 1 CC8, CC10, CC11, CC14; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.region(codigo,nombre,orden,fuente_legal) VALUES ('lateral','Barra lateral',4,'Res.1519/2020 Anexo 1 CC8, CC10, CC11, CC14; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.region(codigo,nombre,orden,fuente_legal) VALUES ('inferior','Franja inferior',5,'Res.1519/2020 Anexo 1 CC8, CC10, CC11, CC14; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.region(codigo,nombre,orden,fuente_legal) VALUES ('pie','Pie de página',6,'Res.1519/2020 Anexo 1 CC8, CC10, CC11, CC14; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_menu(codigo,nombre,orden,fuente_legal) VALUES ('principal','Menú principal del encabezado',1,'Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_menu(codigo,nombre,orden,fuente_legal) VALUES ('topbar','Barra superior con enlace a GOV.CO',2,'Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_menu(codigo,nombre,orden,fuente_legal) VALUES ('menu_destacado','Menú destacado del encabezado (mínimo tres)',3,'Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_menu(codigo,nombre,orden,fuente_legal) VALUES ('lateral','Menú lateral de la sección',4,'Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_menu(codigo,nombre,orden,fuente_legal) VALUES ('migas','Migas de pan',5,'Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_menu(codigo,nombre,orden,fuente_legal) VALUES ('mapa_sitio','Índice del mapa del sitio',6,'Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_menu(codigo,nombre,orden,fuente_legal) VALUES ('pie','Enlaces del pie de página',7,'Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_medio(codigo,nombre,orden,fuente_legal) VALUES ('imagen','Imagen',1,'Res.1519/2020 Anexo 1 CC1-CC3, CC6; matriz filas 6, 7, 14') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_medio(codigo,nombre,orden,fuente_legal) VALUES ('video','Video',2,'Res.1519/2020 Anexo 1 CC1-CC3, CC6; matriz filas 6, 7, 14') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_medio(codigo,nombre,orden,fuente_legal) VALUES ('audio','Audio',3,'Res.1519/2020 Anexo 1 CC1-CC3, CC6; matriz filas 6, 7, 14') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_medio(codigo,nombre,orden,fuente_legal) VALUES ('documento','Documento',4,'Res.1519/2020 Anexo 1 CC1-CC3, CC6; matriz filas 6, 7, 14') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_medio(codigo,nombre,orden,fuente_legal) VALUES ('icono','Icono',5,'Res.1519/2020 Anexo 1 CC1-CC3, CC6; matriz filas 6, 7, 14') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_medio(codigo,nombre,orden,fuente_legal) VALUES ('svg','Gráfico vectorial',6,'Res.1519/2020 Anexo 1 CC1-CC3, CC6; matriz filas 6, 7, 14') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.estado_contenido(codigo,nombre,orden,fuente_legal) VALUES ('borrador','Borrador en edición',1,'Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.estado_contenido(codigo,nombre,orden,fuente_legal) VALUES ('en_revision','En revisión editorial',2,'Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.estado_contenido(codigo,nombre,orden,fuente_legal) VALUES ('aprobado','Aprobado, listo para publicar',3,'Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.estado_contenido(codigo,nombre,orden,fuente_legal) VALUES ('programado','Programado para publicación futura',4,'Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.estado_contenido(codigo,nombre,orden,fuente_legal) VALUES ('publicado','Publicado y visible',5,'Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.estado_contenido(codigo,nombre,orden,fuente_legal) VALUES ('retirado','Retirado de la vista pública (no eliminado)',6,'Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.estado_contenido(codigo,nombre,orden,fuente_legal) VALUES ('archivado','Archivado histórico',7,'Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.rol_editorial(codigo,nombre,orden,fuente_legal) VALUES ('editor','Editor de contenido',1,'Res.1519/2020 Anexo 2 §2.4.1 (responsables de publicación); Res.1519/2020 Anexo 3 num. 24') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.rol_editorial(codigo,nombre,orden,fuente_legal) VALUES ('revisor','Revisor',2,'Res.1519/2020 Anexo 2 §2.4.1 (responsables de publicación); Res.1519/2020 Anexo 3 num. 24') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.rol_editorial(codigo,nombre,orden,fuente_legal) VALUES ('aprobador','Aprobador',3,'Res.1519/2020 Anexo 2 §2.4.1 (responsables de publicación); Res.1519/2020 Anexo 3 num. 24') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.rol_editorial(codigo,nombre,orden,fuente_legal) VALUES ('administrador_contenido','Administrador de contenidos',4,'Res.1519/2020 Anexo 2 §2.4.1 (responsables de publicación); Res.1519/2020 Anexo 3 num. 24') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('nombre','Nombre de la entidad',1,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('sigla','Sigla',2,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('nit','NIT',3,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('mision','Misión',4,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('vision','Visión',5,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('funciones','Funciones y deberes',6,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('deberes','Deberes',7,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('organigrama','Organigrama',8,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('mapa_procesos','Mapa o carta descriptiva de procesos',9,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('norma_creacion','Norma de creación y modificaciones',10,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('direccion_sede_principal','Dirección de la sede principal',11,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('departamento','Departamento',12,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('municipio_distrito','Municipio o distrito',13,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('horario_atencion','Horarios y días de atención',14,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('conmutador','Teléfono conmutador',15,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('linea_gratuita','Línea gratuita o de servicio',16,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('linea_anticorrupcion','Línea anticorrupción',17,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('correo_notificaciones_judiciales','Correo de notificaciones judiciales',18,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('correo_atencion','Correo de atención al ciudadano',19,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('canales_atencion','Canales físicos y electrónicos de atención',20,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('directorio_dependencias','Directorio de dependencias',21,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('mecanismos_supervision','Mecanismos de supervisión',22,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('url_organigrama','URL del organigrama',23,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('url_diario_gaceta','URL del diario o gaceta oficial',24,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('url_suin','URL de SUIN-Juriscol',25,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('url_secop','URL de SECOP',26,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('url_sigep','URL de SIGEP',27,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('url_ekogui','URL de e-Kogui',28,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('politica_privacidad','Política de privacidad y tratamiento de datos',29,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_dato_entidad(codigo,nombre,orden,fuente_legal) VALUES ('aviso_privacidad','Aviso de privacidad',30,'Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.formato_dato(codigo,nombre,orden,fuente_legal) VALUES ('texto','Texto plano',1,'Ley 1712/2014 art. 9; matriz filas 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.formato_dato(codigo,nombre,orden,fuente_legal) VALUES ('html','HTML enriquecido',2,'Ley 1712/2014 art. 9; matriz filas 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.formato_dato(codigo,nombre,orden,fuente_legal) VALUES ('markdown','Markdown',3,'Ley 1712/2014 art. 9; matriz filas 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.formato_dato(codigo,nombre,orden,fuente_legal) VALUES ('url','URL',4,'Ley 1712/2014 art. 9; matriz filas 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.formato_dato(codigo,nombre,orden,fuente_legal) VALUES ('numero','Número',5,'Ley 1712/2014 art. 9; matriz filas 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.formato_dato(codigo,nombre,orden,fuente_legal) VALUES ('fecha','Fecha',6,'Ley 1712/2014 art. 9; matriz filas 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.formato_dato(codigo,nombre,orden,fuente_legal) VALUES ('booleano','Booleano',7,'Ley 1712/2014 art. 9; matriz filas 38-46') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_pie(codigo,nombre,orden,fuente_legal) VALUES ('identidad','Identidad y logos',1,'Res.1519/2020 Anexo 2 §2.2.1-2.2.4; matriz filas 18-28') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_pie(codigo,nombre,orden,fuente_legal) VALUES ('contacto','Datos de contacto',2,'Res.1519/2020 Anexo 2 §2.2.1-2.2.4; matriz filas 18-28') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_pie(codigo,nombre,orden,fuente_legal) VALUES ('enlaces','Enlaces de interés',3,'Res.1519/2020 Anexo 2 §2.2.1-2.2.4; matriz filas 18-28') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_pie(codigo,nombre,orden,fuente_legal) VALUES ('legal','Políticas y avisos legales',4,'Res.1519/2020 Anexo 2 §2.2.1-2.2.4; matriz filas 18-28') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.ubicacion_pie(codigo,nombre,orden,fuente_legal) VALUES ('redes','Redes sociales',5,'Res.1519/2020 Anexo 2 §2.2.1-2.2.4; matriz filas 18-28') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('conmutador','Teléfono conmutador',1,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('linea_gratuita','Línea gratuita o de servicio a la ciudadanía',2,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('linea_anticorrupcion','Línea anticorrupción',3,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('servicio_ciudadania','Línea de servicio al ciudadano',4,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('correo_notificaciones_judiciales','Correo de notificaciones judiciales',5,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('correo_atencion','Correo de atención al ciudadano',6,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('direccion','Dirección física',7,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('horario','Horario de atención',8,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('canal_fisico','Canal físico de atención',9,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_contacto(codigo,nombre,orden,fuente_legal) VALUES ('canal_electronico','Canal electrónico de atención',10,'Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_redireccion(codigo,nombre,orden,fuente_legal) VALUES ('301','Redirección permanente (301)',1,'Res.1519/2020 Anexo 2 §2.4.1 f (fuente única y redirecciones)') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_redireccion(codigo,nombre,orden,fuente_legal) VALUES ('302','Redirección temporal (302)',2,'Res.1519/2020 Anexo 2 §2.4.1 f (fuente única y redirecciones)') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_redireccion(codigo,nombre,orden,fuente_legal) VALUES ('410','Contenido eliminado (410)',3,'Res.1519/2020 Anexo 2 §2.4.1 f (fuente única y redirecciones)') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_aviso(codigo,nombre,orden,fuente_legal) VALUES ('informacion','Información',1,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_aviso(codigo,nombre,orden,fuente_legal) VALUES ('advertencia','Advertencia',2,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_aviso(codigo,nombre,orden,fuente_legal) VALUES ('urgente','Urgente',3,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_aviso(codigo,nombre,orden,fuente_legal) VALUES ('mantenimiento','Mantenimiento programado',4,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_enlace(codigo,nombre,orden,fuente_legal) VALUES ('interno','Página interna del sitio',1,'Res.1519/2020 Anexo 1 CC7, CC13; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_enlace(codigo,nombre,orden,fuente_legal) VALUES ('externo','Sitio externo',2,'Res.1519/2020 Anexo 1 CC7, CC13; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_enlace(codigo,nombre,orden,fuente_legal) VALUES ('documento','Documento descargable',3,'Res.1519/2020 Anexo 1 CC7, CC13; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_enlace(codigo,nombre,orden,fuente_legal) VALUES ('correo','Correo electrónico',4,'Res.1519/2020 Anexo 1 CC7, CC13; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_enlace(codigo,nombre,orden,fuente_legal) VALUES ('telefono','Teléfono',5,'Res.1519/2020 Anexo 1 CC7, CC13; matriz filas 9, 11') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('texto','Texto corto',1,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('texto_largo','Texto largo',2,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('correo','Correo electrónico',3,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('telefono','Teléfono',4,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('fecha','Fecha',5,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('numero','Número',6,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('seleccion','Selección única',7,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('casilla','Casilla de verificación',8,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.tipo_campo(codigo,nombre,orden,fuente_legal) VALUES ('archivo','Archivo adjunto',9,'Res.1519/2020 Anexo 1 CC15; matriz fila 10') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('institucional','Institucional',1,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('servicios','Servicios a la ciudadanía',2,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('participacion','Participación',3,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('contratacion','Contratación',4,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('transparencia','Transparencia',5,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('emergencias','Emergencias',6,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('cultura','Cultura y turismo',7,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;
        INSERT INTO cms.categoria_noticia(codigo,nombre,orden,fuente_legal) VALUES ('general','General',8,'Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274') ON CONFLICT (codigo) DO NOTHING;

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.categoria_noticia IS 'Categoría editorial de una noticia. | Fuente: Res.1519/2020 Anexo 2 §2.4.5; matriz fila 274';
        COMMENT ON COLUMN cms.categoria_noticia."codigo" IS 'Columna codigo de cms.categoria_noticia.';
        COMMENT ON COLUMN cms.categoria_noticia."nombre" IS 'Columna nombre de cms.categoria_noticia.';
        COMMENT ON COLUMN cms.categoria_noticia."descripcion" IS 'Columna descripcion de cms.categoria_noticia.';
        COMMENT ON COLUMN cms.categoria_noticia."orden" IS 'Columna orden de cms.categoria_noticia.';
        COMMENT ON COLUMN cms.categoria_noticia."esta_activo" IS 'Columna esta_activo de cms.categoria_noticia.';
        COMMENT ON COLUMN cms.categoria_noticia."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.categoria_noticia."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.estado_contenido IS 'Estado editorial de una versión de contenido. | Fuente: Res.1519/2020 art. 5 (no eliminar lo publicado); Ley 1712/2014 art. 10 par.';
        COMMENT ON COLUMN cms.estado_contenido."codigo" IS 'Columna codigo de cms.estado_contenido.';
        COMMENT ON COLUMN cms.estado_contenido."nombre" IS 'Columna nombre de cms.estado_contenido.';
        COMMENT ON COLUMN cms.estado_contenido."descripcion" IS 'Columna descripcion de cms.estado_contenido.';
        COMMENT ON COLUMN cms.estado_contenido."orden" IS 'Columna orden de cms.estado_contenido.';
        COMMENT ON COLUMN cms.estado_contenido."esta_activo" IS 'Columna esta_activo de cms.estado_contenido.';
        COMMENT ON COLUMN cms.estado_contenido."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.estado_contenido."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.formato_dato IS 'Formato del valor de un dato de entidad. | Fuente: Ley 1712/2014 art. 9; matriz filas 38-46';
        COMMENT ON COLUMN cms.formato_dato."codigo" IS 'Columna codigo de cms.formato_dato.';
        COMMENT ON COLUMN cms.formato_dato."nombre" IS 'Columna nombre de cms.formato_dato.';
        COMMENT ON COLUMN cms.formato_dato."descripcion" IS 'Columna descripcion de cms.formato_dato.';
        COMMENT ON COLUMN cms.formato_dato."orden" IS 'Columna orden de cms.formato_dato.';
        COMMENT ON COLUMN cms.formato_dato."esta_activo" IS 'Columna esta_activo de cms.formato_dato.';
        COMMENT ON COLUMN cms.formato_dato."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.formato_dato."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.idioma IS 'Idioma de publicación del contenido (matriz fila 13: español claro). | Fuente: Ley 1712/2014 art. 9; Res.1519/2020 Anexo 2 §2.1; Decreto 1081/2015';
        COMMENT ON COLUMN cms.idioma."codigo" IS 'Columna codigo de cms.idioma.';
        COMMENT ON COLUMN cms.idioma."nombre" IS 'Columna nombre de cms.idioma.';
        COMMENT ON COLUMN cms.idioma."descripcion" IS 'Columna descripcion de cms.idioma.';
        COMMENT ON COLUMN cms.idioma."orden" IS 'Columna orden de cms.idioma.';
        COMMENT ON COLUMN cms.idioma."esta_activo" IS 'Columna esta_activo de cms.idioma.';
        COMMENT ON COLUMN cms.idioma."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.idioma."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.region IS 'Región de la plantilla donde se inserta un bloque. | Fuente: Res.1519/2020 Anexo 1 CC8, CC10, CC11, CC14; matriz filas 9, 11';
        COMMENT ON COLUMN cms.region."codigo" IS 'Columna codigo de cms.region.';
        COMMENT ON COLUMN cms.region."nombre" IS 'Columna nombre de cms.region.';
        COMMENT ON COLUMN cms.region."descripcion" IS 'Columna descripcion de cms.region.';
        COMMENT ON COLUMN cms.region."orden" IS 'Columna orden de cms.region.';
        COMMENT ON COLUMN cms.region."esta_activo" IS 'Columna esta_activo de cms.region.';
        COMMENT ON COLUMN cms.region."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.region."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.rol_editorial IS 'Rol dentro del flujo editorial del CMS. | Fuente: Res.1519/2020 Anexo 2 §2.4.1 (responsables de publicación); Res.1519/2020 Anexo 3 num. 24';
        COMMENT ON COLUMN cms.rol_editorial."codigo" IS 'Columna codigo de cms.rol_editorial.';
        COMMENT ON COLUMN cms.rol_editorial."nombre" IS 'Columna nombre de cms.rol_editorial.';
        COMMENT ON COLUMN cms.rol_editorial."descripcion" IS 'Columna descripcion de cms.rol_editorial.';
        COMMENT ON COLUMN cms.rol_editorial."orden" IS 'Columna orden de cms.rol_editorial.';
        COMMENT ON COLUMN cms.rol_editorial."esta_activo" IS 'Columna esta_activo de cms.rol_editorial.';
        COMMENT ON COLUMN cms.rol_editorial."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.rol_editorial."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_aviso IS 'Naturaleza del aviso publicado en el sitio. | Fuente: Res.1519/2020 Anexo 1 CC15; matriz fila 10';
        COMMENT ON COLUMN cms.tipo_aviso."codigo" IS 'Columna codigo de cms.tipo_aviso.';
        COMMENT ON COLUMN cms.tipo_aviso."nombre" IS 'Columna nombre de cms.tipo_aviso.';
        COMMENT ON COLUMN cms.tipo_aviso."descripcion" IS 'Columna descripcion de cms.tipo_aviso.';
        COMMENT ON COLUMN cms.tipo_aviso."orden" IS 'Columna orden de cms.tipo_aviso.';
        COMMENT ON COLUMN cms.tipo_aviso."esta_activo" IS 'Columna esta_activo de cms.tipo_aviso.';
        COMMENT ON COLUMN cms.tipo_aviso."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_aviso."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_bloque IS 'Tipo de bloque de contenido que se inserta en una página. | Fuente: Res.1519/2020 Anexo 1 CC1-CC3, CC8-CC11; Res.1519/2020 Anexo 2 §2.4; matriz filas 6, 7, 9, 12';
        COMMENT ON COLUMN cms.tipo_bloque."codigo" IS 'Columna codigo de cms.tipo_bloque.';
        COMMENT ON COLUMN cms.tipo_bloque."nombre" IS 'Columna nombre de cms.tipo_bloque.';
        COMMENT ON COLUMN cms.tipo_bloque."descripcion" IS 'Columna descripcion de cms.tipo_bloque.';
        COMMENT ON COLUMN cms.tipo_bloque."orden" IS 'Columna orden de cms.tipo_bloque.';
        COMMENT ON COLUMN cms.tipo_bloque."esta_activo" IS 'Columna esta_activo de cms.tipo_bloque.';
        COMMENT ON COLUMN cms.tipo_bloque."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_bloque."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_campo IS 'Tipo de control de un campo de formulario. | Fuente: Res.1519/2020 Anexo 1 CC15; matriz fila 10';
        COMMENT ON COLUMN cms.tipo_campo."codigo" IS 'Columna codigo de cms.tipo_campo.';
        COMMENT ON COLUMN cms.tipo_campo."nombre" IS 'Columna nombre de cms.tipo_campo.';
        COMMENT ON COLUMN cms.tipo_campo."descripcion" IS 'Columna descripcion de cms.tipo_campo.';
        COMMENT ON COLUMN cms.tipo_campo."orden" IS 'Columna orden de cms.tipo_campo.';
        COMMENT ON COLUMN cms.tipo_campo."esta_activo" IS 'Columna esta_activo de cms.tipo_campo.';
        COMMENT ON COLUMN cms.tipo_campo."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_campo."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_contacto IS 'Tipo de dato de contacto publicado. | Fuente: Res.1519/2020 Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 23-27';
        COMMENT ON COLUMN cms.tipo_contacto."codigo" IS 'Columna codigo de cms.tipo_contacto.';
        COMMENT ON COLUMN cms.tipo_contacto."nombre" IS 'Columna nombre de cms.tipo_contacto.';
        COMMENT ON COLUMN cms.tipo_contacto."descripcion" IS 'Columna descripcion de cms.tipo_contacto.';
        COMMENT ON COLUMN cms.tipo_contacto."orden" IS 'Columna orden de cms.tipo_contacto.';
        COMMENT ON COLUMN cms.tipo_contacto."esta_activo" IS 'Columna esta_activo de cms.tipo_contacto.';
        COMMENT ON COLUMN cms.tipo_contacto."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_contacto."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_dato_entidad IS 'Dato de la entidad administrable desde el panel. | Fuente: Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2; matriz filas 20, 38-46';
        COMMENT ON COLUMN cms.tipo_dato_entidad."codigo" IS 'Columna codigo de cms.tipo_dato_entidad.';
        COMMENT ON COLUMN cms.tipo_dato_entidad."nombre" IS 'Columna nombre de cms.tipo_dato_entidad.';
        COMMENT ON COLUMN cms.tipo_dato_entidad."descripcion" IS 'Columna descripcion de cms.tipo_dato_entidad.';
        COMMENT ON COLUMN cms.tipo_dato_entidad."orden" IS 'Columna orden de cms.tipo_dato_entidad.';
        COMMENT ON COLUMN cms.tipo_dato_entidad."esta_activo" IS 'Columna esta_activo de cms.tipo_dato_entidad.';
        COMMENT ON COLUMN cms.tipo_dato_entidad."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_dato_entidad."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_enlace IS 'Destino de un enlace editorial. | Fuente: Res.1519/2020 Anexo 1 CC7, CC13; matriz filas 9, 11';
        COMMENT ON COLUMN cms.tipo_enlace."codigo" IS 'Columna codigo de cms.tipo_enlace.';
        COMMENT ON COLUMN cms.tipo_enlace."nombre" IS 'Columna nombre de cms.tipo_enlace.';
        COMMENT ON COLUMN cms.tipo_enlace."descripcion" IS 'Columna descripcion de cms.tipo_enlace.';
        COMMENT ON COLUMN cms.tipo_enlace."orden" IS 'Columna orden de cms.tipo_enlace.';
        COMMENT ON COLUMN cms.tipo_enlace."esta_activo" IS 'Columna esta_activo de cms.tipo_enlace.';
        COMMENT ON COLUMN cms.tipo_enlace."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_enlace."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_medio IS 'Tipo de recurso de la mediateca. | Fuente: Res.1519/2020 Anexo 1 CC1-CC3, CC6; matriz filas 6, 7, 14';
        COMMENT ON COLUMN cms.tipo_medio."codigo" IS 'Columna codigo de cms.tipo_medio.';
        COMMENT ON COLUMN cms.tipo_medio."nombre" IS 'Columna nombre de cms.tipo_medio.';
        COMMENT ON COLUMN cms.tipo_medio."descripcion" IS 'Columna descripcion de cms.tipo_medio.';
        COMMENT ON COLUMN cms.tipo_medio."orden" IS 'Columna orden de cms.tipo_medio.';
        COMMENT ON COLUMN cms.tipo_medio."esta_activo" IS 'Columna esta_activo de cms.tipo_medio.';
        COMMENT ON COLUMN cms.tipo_medio."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_medio."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_pagina IS 'Tipo de página del árbol del sitio. | Fuente: Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4';
        COMMENT ON COLUMN cms.tipo_pagina."codigo" IS 'Columna codigo de cms.tipo_pagina.';
        COMMENT ON COLUMN cms.tipo_pagina."nombre" IS 'Columna nombre de cms.tipo_pagina.';
        COMMENT ON COLUMN cms.tipo_pagina."descripcion" IS 'Columna descripcion de cms.tipo_pagina.';
        COMMENT ON COLUMN cms.tipo_pagina."orden" IS 'Columna orden de cms.tipo_pagina.';
        COMMENT ON COLUMN cms.tipo_pagina."esta_activo" IS 'Columna esta_activo de cms.tipo_pagina.';
        COMMENT ON COLUMN cms.tipo_pagina."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_pagina."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_redireccion IS 'Código de estado de una redirección HTTP. | Fuente: Res.1519/2020 Anexo 2 §2.4.1 f (fuente única y redirecciones)';
        COMMENT ON COLUMN cms.tipo_redireccion."codigo" IS 'Columna codigo de cms.tipo_redireccion.';
        COMMENT ON COLUMN cms.tipo_redireccion."nombre" IS 'Columna nombre de cms.tipo_redireccion.';
        COMMENT ON COLUMN cms.tipo_redireccion."descripcion" IS 'Columna descripcion de cms.tipo_redireccion.';
        COMMENT ON COLUMN cms.tipo_redireccion."orden" IS 'Columna orden de cms.tipo_redireccion.';
        COMMENT ON COLUMN cms.tipo_redireccion."esta_activo" IS 'Columna esta_activo de cms.tipo_redireccion.';
        COMMENT ON COLUMN cms.tipo_redireccion."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_redireccion."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.tipo_sitio IS 'Naturaleza del sitio: principal de la entidad o micrositio de dependencia. | Fuente: Decreto Ley 2106/2019 art. 14 (una sede, múltiples micrositios); Res.1519/2020 Anexo 2 §2.4';
        COMMENT ON COLUMN cms.tipo_sitio."codigo" IS 'Columna codigo de cms.tipo_sitio.';
        COMMENT ON COLUMN cms.tipo_sitio."nombre" IS 'Columna nombre de cms.tipo_sitio.';
        COMMENT ON COLUMN cms.tipo_sitio."descripcion" IS 'Columna descripcion de cms.tipo_sitio.';
        COMMENT ON COLUMN cms.tipo_sitio."orden" IS 'Columna orden de cms.tipo_sitio.';
        COMMENT ON COLUMN cms.tipo_sitio."esta_activo" IS 'Columna esta_activo de cms.tipo_sitio.';
        COMMENT ON COLUMN cms.tipo_sitio."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.tipo_sitio."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.ubicacion_menu IS 'Ubicación de un menú en el shell del sitio. | Fuente: Res.1519/2020 Anexo 2 §2.1.1 y §2.4; matriz filas 17, 34-36';
        COMMENT ON COLUMN cms.ubicacion_menu."codigo" IS 'Columna codigo de cms.ubicacion_menu.';
        COMMENT ON COLUMN cms.ubicacion_menu."nombre" IS 'Columna nombre de cms.ubicacion_menu.';
        COMMENT ON COLUMN cms.ubicacion_menu."descripcion" IS 'Columna descripcion de cms.ubicacion_menu.';
        COMMENT ON COLUMN cms.ubicacion_menu."orden" IS 'Columna orden de cms.ubicacion_menu.';
        COMMENT ON COLUMN cms.ubicacion_menu."esta_activo" IS 'Columna esta_activo de cms.ubicacion_menu.';
        COMMENT ON COLUMN cms.ubicacion_menu."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.ubicacion_menu."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.ubicacion_pie IS 'Columna o zona del pie de página. | Fuente: Res.1519/2020 Anexo 2 §2.2.1-2.2.4; matriz filas 18-28';
        COMMENT ON COLUMN cms.ubicacion_pie."codigo" IS 'Columna codigo de cms.ubicacion_pie.';
        COMMENT ON COLUMN cms.ubicacion_pie."nombre" IS 'Columna nombre de cms.ubicacion_pie.';
        COMMENT ON COLUMN cms.ubicacion_pie."descripcion" IS 'Columna descripcion de cms.ubicacion_pie.';
        COMMENT ON COLUMN cms.ubicacion_pie."orden" IS 'Columna orden de cms.ubicacion_pie.';
        COMMENT ON COLUMN cms.ubicacion_pie."esta_activo" IS 'Columna esta_activo de cms.ubicacion_pie.';
        COMMENT ON COLUMN cms.ubicacion_pie."fuente_legal" IS 'Norma/anexo del que proviene el valor';
        COMMENT ON COLUMN cms.ubicacion_pie."id" IS 'Identificador interno (bigint identity).';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP SCHEMA IF EXISTS cms CASCADE;
        SQL);
    }
};
