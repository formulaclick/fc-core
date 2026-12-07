# Reglas para agentes (Claude Code, Cursor…)

- Todo en castellano: textos, comentarios, commits y PR.
- Prefijo `fcc_` en funciones, hooks y opciones nuevas (`FCC_` en constantes); text domain `fc-core`.
  Excepción: las del modo mantenimiento (`fc_maintenance*`) son las del snippet de WPCode al que sustituye y no
  se renombran. FC Core no guarda compatibilidad con FC Origin (ni opciones, ni constantes, ni detección del tema).
- Cada módulo vive en `fc-core/modules/<clave>/` y se registra en `fcc_modules()` (`includes/modules.php`).
  Un módulo apagado no carga nada. Nada de un módulo se usa desde otro sin `function_exists()`.
- El plugin no depende del tema: nada de `get_template_directory()` ni de funciones de ningún tema ni de
  Pencilino. Las plantillas se pueden sustituir desde el tema en `fc-core/<archivo>.php`.
- El estilo propio, mínimo y con variables de LWPR con valores de respaldo.
- FC Core es para cualquier WordPress, también webs existentes que no se han hecho con el método. Lo que solo sirve
  para fabricar webs (snapshots, reset, FC Base, importación) va en formulaclick/fc-factory, no aquí.
- Nunca se modifica el repositorio formulaclick/fc-origin desde aquí.
- Antes de cada push: `composer check` (sintaxis + funciones repetidas + PHPCS). Trabajo en `develop`; a `main` solo por PR,
  con la versión subida en la cabecera de `fc-core/fc-core.php`, `FC_CORE_VERSION` y `CHANGELOG.md`.
