# FC Core by Formula Click

Plugin con la funcionalidad común de las webs WordPress de Formula Click (método FC Pencilino).
Lo que todas las webs llevan vive aquí y se actualiza en todas a la vez; lo propio de cada cliente
va en su tema o en un snippet de WPCode.

Cada función es un **módulo** que se enciende o apaga por web en «Ajustes de la web» > Módulos.

| Módulo | Qué hace |
| --- | --- |
| Modo mantenimiento | «Próximamente» (200) o «Mantenimiento» (503 + Retry-After), con noindex. Elige quién ve la web normal. No bloquea el escritorio, la API REST (MCP), AJAX ni cron. |
| Páginas legales | Aviso legal, privacidad y cookies con los datos del titular y los textos de la casa. Etiquetas `{{titular}}`, `{{nif}}`… en el texto de cada página. |
| Diagnóstico hosting | Herramientas > Diagnóstico hosting: mide load, CPU, disco, MySQL, estático, REST y portada, y dice si la lentitud es del servidor o de WordPress, con informe para el ticket del hosting. Apagado por defecto. |

Además, se actualiza desde las releases de este repositorio como cualquier plugin.

Especificación: «FC Core: especificación v1» (Claude Doc del proyecto WP Factory - Pencilino).

## Estructura del repositorio

```
fc-core/                    El plugin (lo que se instala en las webs)
  fc-core.php               Cabecera, constantes y arranque
  includes/                 Ajustes de la web, registro de módulos y actualizaciones
  modules/maintenance/      Modo mantenimiento (lógica, plantilla y CSS)
  modules/legal/            Páginas legales (lógica y textos de la casa)
  modules/host-probe/       Diagnóstico hosting (página de Herramientas, CSS y JS)
  vendor/plugin-update-checker/
.github/workflows/          Revisión, despliegue en la web de ensayo y publicación de versiones
AGENTS.md                   Reglas para Claude Code, Cursor y cualquier agente que toque el código
```

## Cómo se trabaja

```
develop ─▶ fc-core.fcdev.es (ensayo) ─▶ main ─▶ release vX.Y.Z ─▶ webs de clientes
```

1. **Cambio en `develop`**: commit y push directamente.
2. **Revisión automática** en cada push: sintaxis PHP 7.4 y 8.4, normas de WordPress (PHPCS) y versión.
3. **Despliegue automático** en fc-core.fcdev.es si todo está en verde (por SSH, con los secretos
   `STAGING_SSH_KEY`, `STAGING_HOST`, `STAGING_PORT`, `STAGING_USER` y `STAGING_PLUGINS_PATH`, que acaba
   en `/wp-content/plugins`). Sin secretos, el paso se salta con un aviso.
4. **PR de `develop` a `main`** con la versión subida en la cabecera de `fc-core/fc-core.php`, en
   `FCC_VERSION` y en `CHANGELOG.md`. La revisión comprueba que la versión sube.
5. **Igor fusiona la PR**: la Action crea sola la release `vX.Y.Z` con `fc-core.zip` y las webs lo ven
   como «Actualización disponible». Si la versión no cambió, no publica nada.

Nadie edita archivos del plugin directamente en un servidor: el siguiente despliegue los pisa.

### En local

```bash
git clone https://github.com/formulaclick/fc-core.git
cd fc-core
git checkout develop
composer install        # solo herramientas de revisión
composer check          # sintaxis + normas, lo mismo que la Action
```

### Versiones

`1.0.1`: arreglos. `1.1.0`: mejoras o módulos nuevos compatibles. `2.0.0`: cambios que pueden romper
algo en las webs (quitar o renombrar funciones, filtros u opciones). Estos últimos se revisan web a web.

## Instalar FC Core en una web

1. Subir `fc-core.zip` (de la última release) en Plugins > Añadir nuevo > Subir plugin, y activarlo.
2. Para recibir actualizaciones, añadir a `wp-config.php` un token de GitHub de solo lectura
   (*fine-grained*, con acceso a este repositorio y permiso **Contents: Read-only**). El mismo token
   puede dar acceso también a fc-origin:

   ```php
   define( 'FC_GITHUB_TOKEN', 'github_pat_...' );
   ```

   Si la web ya tiene `FC_ORIGIN_GITHUB_TOKEN`, se usa ese. En la web de ensayo, que se actualiza
   desde `develop`, se apaga con `define( 'FCC_DISABLE_UPDATER', true );`.
3. Rellenar «Ajustes de la web» > Textos legales y pulsar «Crear las páginas que faltan».

## Convivencia con FC Origin

Los módulos usan las mismas opciones que FC Origin (`fc_maintenance*`, `fc_legal*`), así que una web
puede pasar de FC Origin a FC Core sin perder ajustes ni textos. Si el tema activo es FC Origin, FC Core
deja apagados el mantenimiento y los legales y avisa en el escritorio.

## Para el tema de cada web

- `fcc_settings_tabs` (filtro) y `fcc_register_settings` (acción): pestañas propias en «Ajustes de la web».
- `fc-core/mantenimiento.php` en el tema: sustituye la página de mantenimiento.
- `fcc_legal_show_updated` (filtro): quita la fecha «Última actualización» si el tema ya la pinta.
- `fcc_legal_url( 'aviso' | 'privacidad' | 'cookies' )`: enlaces del pie a las páginas legales.
- En Pencilino, el texto legal se pinta como región gestionada con `provider: wordpress`; no se copia a Pencilino.
