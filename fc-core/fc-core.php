<?php
/**
 * Plugin Name:       FC Core by Formula Click
 * Plugin URI:        https://github.com/formulaclick/fc-core
 * Description:       Mejoras para cualquier web WordPress, nueva o existente: seguridad, emails, escritorio, medios, modo mantenimiento, páginas legales y más, en módulos que se activan por web.
 * Version:           2.6.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Formula Click
 * Author URI:        https://formulaclick.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fc-core
 * Domain Path:       /languages
 *
 * NO MODIFICAR ESTE PLUGIN DESDE LA WEB NI DESDE EL PROYECTO DE UN CLIENTE.
 * FC Core solo se cambia en el repositorio formulaclick/fc-core. Lo propio de
 * cada web va en su tema o en un snippet de WPCode. Reglas: AGENTS.md del repo.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'FC_CORE_VERSION', '2.6.0' );
define( 'FC_CORE_FILE', __FILE__ );
define( 'FC_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'FC_CORE_URL', plugin_dir_url( __FILE__ ) );

require FC_CORE_DIR . 'includes/functions.php';
require FC_CORE_DIR . 'includes/settings.php';
require FC_CORE_DIR . 'includes/access.php';
require FC_CORE_DIR . 'includes/modules.php';
require FC_CORE_DIR . 'includes/license.php';
require FC_CORE_DIR . 'includes/updater.php';
require FC_CORE_DIR . 'includes/htaccess.php';
require FC_CORE_DIR . 'includes/admin.php';
require FC_CORE_DIR . 'includes/admin-home.php';
require FC_CORE_DIR . 'includes/admin-art.php';
require FC_CORE_DIR . 'includes/admin-modules.php';
require FC_CORE_DIR . 'includes/admin-logs.php';

add_action( 'plugins_loaded', 'fcc_load_modules', 5 );

/**
 * Al desactivar el plugin: fuera las reglas de .htaccess y las tareas programadas.
 */
function fcc_deactivate() {
	fcc_htaccess_remove();
	wp_clear_scheduled_hook( 'fcc_activity_prune' );
	wp_clear_scheduled_hook( 'fcc_mail_log_prune' );
	wp_clear_scheduled_hook( 'fcc_license_daily' );

	if ( function_exists( 'fcc_verify_release_all' ) ) {
		fcc_verify_release_all();
	}
}
register_deactivation_hook( __FILE__, 'fcc_deactivate' );
