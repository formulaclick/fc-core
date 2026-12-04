<?php
/**
 * Guía de marca (página privada brand-guide, slug que exige Pencilino). Se lee del main.css real, así que no se queda desfasada.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;

get_header();

$css_file = get_theme_file_path( 'assets/css/main.css' );
$css      = is_readable( $css_file ) ? (string) file_get_contents( $css_file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Archivo local del tema.

$vars = array();
if ( preg_match( '/:root\s*\{(.*?)\n\}/s', $css, $root ) ) {
	preg_match_all( '/--([a-z0-9-]+)\s*:\s*([^;]+);/i', $root[1], $found, PREG_SET_ORDER );
	foreach ( $found as $row ) {
		$vars[ $row[1] ] = trim( $row[2] );
	}
}
$pick = static function ( $pattern ) use ( $vars ) {
	return array_filter( $vars, static function ( $name ) use ( $pattern ) {
		return (bool) preg_match( $pattern, $name );
	}, ARRAY_FILTER_USE_KEY );
};
$colours = $pick( '/^pcl-primary-/' );
$fonts   = $pick( '/^pcl-(heading|body)-font$/' );
$sizes   = $pick( '/^pcl-size-/' );
preg_match_all( '/\.(pcl-[a-z0-9-]+)/', $css, $class_matches );
$classes = array_values( array_unique( $class_matches[1] ) );
sort( $classes );
$prompt = function_exists( 'pencilino_cleanup_prompt' ) && current_user_can( 'edit_pages' ) ? pencilino_cleanup_prompt() : '';
?>
<main id="main">
<section class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-64 pcl-flex-column pcl-gap-24">
	<p class="pcl-sub-title pcl-subtitle-on-light">Guía de marca</p>
	<h1 class="pcl-title-2 pcl-heading-on-light">Sistema de diseño de <?php bloginfo( 'name' ); ?></h1>
	<p class="pcl-body-l pcl-body-on-light measure-m">Todo lo de esta página se lee de la hoja de estilos del tema: <?php echo esc_html( count( $vars ) ); ?> variables y <?php echo esc_html( count( $classes ) ); ?> clases con el prefijo <code>pcl-</code>.</p>
	<?php if ( $prompt ) : ?>
		<textarea class="pcl-body-s" readonly rows="4"><?php echo esc_textarea( $prompt ); ?></textarea>
	<?php endif; ?>
</section>
<section class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-48 pcl-flex-column pcl-gap-24">
	<h2 class="pcl-title-3 pcl-heading-on-light">Colores</h2>
	<div class="grid-4 pcl-gap-16">
		<?php foreach ( $colours as $name => $value ) : ?>
			<div class="pcl-card pcl-flex-column">
				<div style="background-color: var(--<?php echo esc_attr( $name ); ?>); height: 4.5rem;"></div>
				<div class="pcl-pad-16"><p class="pcl-body-s pcl-heading-on-light"><code>--<?php echo esc_html( $name ); ?></code></p><p class="pcl-body-s pcl-detail-on-light"><?php echo esc_html( $value ); ?></p></div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
<section class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-48 pcl-flex-column pcl-gap-24">
	<h2 class="pcl-title-3 pcl-heading-on-light">Tipografía</h2>
	<?php foreach ( $fonts as $name => $value ) : ?>
		<p class="pcl-body-s pcl-detail-on-light"><code>--<?php echo esc_html( $name ); ?></code>: <?php echo esc_html( $value ); ?></p>
	<?php endforeach; ?>
	<?php foreach ( range( 1, 6 ) as $n ) : ?>
		<p class="pcl-title-<?php echo (int) $n; ?> pcl-heading-on-light pcl-use-heading-font">.pcl-title-<?php echo (int) $n; ?></p>
	<?php endforeach; ?>
	<p class="pcl-body-l pcl-body-on-light">.pcl-body-l: texto de introducción.</p>
	<p class="pcl-body-m pcl-body-on-light">.pcl-body-m: texto normal.</p>
	<p class="pcl-body-s pcl-body-on-light">.pcl-body-s: pies de foto y letra pequeña.</p>
</section>
<section class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-48 pcl-flex-column pcl-gap-24">
	<h2 class="pcl-title-3 pcl-heading-on-light">Espacios (escala 4pt)</h2>
	<div class="pcl-flex-column pcl-gap-8">
		<?php foreach ( $sizes as $name => $value ) : ?>
			<div class="pcl-flex-row pcl-flex-align-center pcl-gap-16"><p class="pcl-body-s pcl-detail-on-light" style="min-width: 10rem;"><code>--<?php echo esc_html( $name ); ?></code></p><span class="pcl-bg-brand-1" style="display: block; height: 0.75rem; width: var(--<?php echo esc_attr( $name ); ?>);"></span></div>
		<?php endforeach; ?>
	</div>
</section>
<section class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-48 pcl-flex-column pcl-gap-24">
	<h2 class="pcl-title-3 pcl-heading-on-light">Componentes</h2>
	<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16"><a class="pcl-btn-solid" href="#main">Botón principal</a><a class="pcl-btn-outline" href="#main">Botón secundario</a><a class="pcl-text-link pcl-link-on-light" href="#main">Enlace de texto</a></div>
	<div class="pcl-bg-dark-1 pcl-pad-32 pcl-rounded-l pcl-flex-row pcl-flex-wrap pcl-gap-16"><a class="pcl-btn-solid-on-dark" href="#main">Principal sobre oscuro</a><a class="pcl-btn-outline-on-dark" href="#main">Secundario sobre oscuro</a></div>
</section>
<section class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-96 pcl-flex-column pcl-gap-16">
	<h2 class="pcl-title-3 pcl-heading-on-light">Clases</h2>
	<p class="pcl-body-s pcl-body-on-light"><?php echo esc_html( implode( ' · ', $classes ) ); ?></p>
</section>
</main>
<?php
get_footer();