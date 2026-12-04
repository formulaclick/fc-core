<?php
/**
 * Formulario de búsqueda.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;
?>
<form role="search" method="get" class="search-box pcl-flex-row pcl-gap-8" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr-only" for="search-field"><?php esc_html_e( 'Buscar', 'fc-base' ); ?></label>
	<input class="search-box__input" id="search-field" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
	<button class="pcl-btn-solid" type="submit"><?php esc_html_e( 'Buscar', 'fc-base' ); ?></button>
</form>