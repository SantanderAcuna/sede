# Diseño — Fase 3: usuarios y servidores públicos

## 1. Esquema `per`

- `per.persona`: `uuid`, `tipo_documento_id`, `numero_documento_cifrado`, `documento_hash`, `nombres_apellidos`, nacimiento, `es_pep`, `url_hoja_de_vida`, publicación/retiro, auditoría. El documento se cifra con la clave de aplicación; el hash permite detectar duplicados sin descifrar.
- `per.vinculacion`: persona, dependencia, tipo, cargo, correo, teléfono, `escala_salarial_id`, desde/hasta, acto, publicación/retiro; `UNIQUE(persona_id,cargo,desde)` y `CHECK` de fechas.
- `per.formacion_academica`, `per.experiencia_laboral`: hijas de persona con publicación/retiro.
- `per.escala_salarial`: `codigo` único, `grado`, `categoria`, `valor`, publicación/retiro.
- `per.vinculacion_contrato`: objeto, valor, fechas, publicación/retiro.
- `per.hoja_vida_publicada`: persona, cargo aspirado, proceso, documento, correo de comentarios, fecha de publicación/retiro.
- `public.users.persona_id` FK única a `per.persona` (columna nueva de F3).
- `ent.dependencia.responsable_id` FK a `users`, columna nueva de F3, con índice único parcial de responsables activos.

## 2. Vistas públicas

- `per.v_servidor_publico`: lista blanca (uuid, nombres, cargo, dependencia, tipo, correo, teléfono, desde, escala formateada); excluye documento, tipo y PEP.
- `per.v_hoja_vida_publica`: aspirante, cargo, proceso, publicación, documento, correo; solo publicadas.
- RLS: `sede_lectura` solo lee las vistas, no las tablas base.

## 3. API

| Ruta | Permiso | Uso |
|---|---|---|
| `GET/POST/PATCH/DELETE /api/v1/panel/servidores` | `servidores.*` | CRUD de personas/vinculaciones |
| `GET/POST/PATCH/DELETE /api/v1/panel/escalas` | `escalas.*` | Catálogo salarial |
| `GET /api/v1/site/servidores` | público | Índice 1.5 con `page`, `dependencia`, `tipo`, `q` |
| `GET /api/v1/site/servidores/{uuid}` | público | Ficha 1.5 |
| `GET /api/v1/site/hojas-vida` | público | 1.14 |

Contrato: PATCH, nunca PUT; `{success,message,data,errors}`; solo campos de lista blanca.

## 4. Panel

- Menú **Servidores**: lista con búsqueda, filtros y estado; formulario con pestañas de datos, formación, experiencia, vinculación, escala y contrato.
- Menú **Escalas salariales**: lista y formulario.
- **Hojas de vida**: lista de aspirantes, publicación y retiro.
- Componentes base existentes (`DataTable`, `FormField`, `ConfirmModal`).

## 5. Sitio

- `/transparencia/informacion-entidad/directorio-servidores`: índice con filtros y tabla; ficha `/transparencia/informacion-entidad/directorio-servidores/{uuid}`.
- `/transparencia/informacion-entidad/hojas-de-vida`: tabla de aspirantes publicados.
- Fichas con `noindex`; datos de documento/PEP nunca en HTML.

## 6. Pruebas

- Migraciones/rollback; únicos; fechas; cifrado/hash.
- CRUD y permisos; PII fuera de API/HTML; filtros/paginación.
- 1.14 solo publicadas; responsable único.
- Accesibilidad y staging.

## 7. Retroceso

`migrate:rollback` revierte solo el subconjunto `per` de F3; `users.persona_id` y el índice de responsable se revierten con la migración. No se borran datos existentes de F1/F2.
