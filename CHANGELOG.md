# Cambios

Formato: una sección `## [X.Y.Z] - AAAA-MM-DD` por versión, la más reciente arriba. El texto de cada
sección es el de su release en GitHub.

## [1.1.0] - 2026-12-03

- Módulo nuevo **Diagnóstico hosting** (apagado por defecto): Herramientas > Diagnóstico hosting y enlace
  en la barra de administración. Mide load y CPUs, CPU de PHP, disco, MySQL (SELECT 1 y autoload),
  un estático, la API REST y la portada, da un veredicto (servidor, WordPress, red o mixto) y prepara
  un informe para el ticket del hosting. Sustituye al snippet de WPCode «FC Diagnóstico hosting»: si el
  snippet sigue activo, el módulo no se carga y avisa.
- Los módulos pueden venir apagados en una instalación nueva (`'default' => false` en `fcc_modules()`).

## [1.0.0] - 2026-12-03

Primera versión.

- Página «Ajustes de la web» con pestañas y pestaña «Módulos» para encender o apagar cada módulo.
- Módulo **Modo mantenimiento**: modos «Próximamente» (200) y «Mantenimiento» (503 + Retry-After),
  noindex, acceso por permisos o roles, aviso en la barra de administración y vaciado de caché. Página
  propia que funciona con cualquier tema y usa las variables de LWPR si existen.
- Módulo **Páginas legales**: datos del titular, qué tiene la web, asignación y creación de las páginas
  con el texto base, etiquetas `{{...}}` y fecha de última actualización. El texto sale dentro de la
  plantilla de página del tema.
- Actualizaciones desde las releases de GitHub con `FC_GITHUB_TOKEN` (o `FC_ORIGIN_GITHUB_TOKEN`).
- Compatible con las opciones de FC Origin; con FC Origin activo, sus módulos equivalentes se apagan.
