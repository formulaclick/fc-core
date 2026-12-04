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
<?php
// Clases agrupadas para verlas aplicadas. Lo que no encaja en ningún grupo va a «Más clases».
$groups = array(
	'bg'     => array(),
	'btn'    => array(),
	'badge'  => array(),
	'link'   => array(),
	'colour' => array(),
	'box'    => array(),
	'rest'   => array(),
);
foreach ( $classes as $class ) {
	if ( preg_match( '/^pcl-bg-/', $class ) ) {
		$groups['bg'][] = $class;
	} elseif ( preg_match( '/^pcl-btn-/', $class ) ) {
		$groups['btn'][] = $class;
	} elseif ( preg_match( '/^pcl-badge-/', $class ) ) {
		$groups['badge'][] = $class;
	} elseif ( preg_match( '/^pcl-(link-on-|text-link$)/', $class ) ) {
		$groups['link'][] = $class;
	} elseif ( preg_match( '/^pcl-(heading|body|subtitle|detail)-on-(dark|light)$/', $class ) ) {
		$groups['colour'][] = $class;
	} elseif ( preg_match( '/^pcl-(card$|shadow-|rounded-)/', $class ) ) {
		$groups['box'][] = $class;
	} elseif ( ! preg_match( '/^pcl-(title-\d|body-[lms]|sub-title)$/', $class ) ) {
		$groups['rest'][] = $class;
	}
}
$on_dark = static function ( $class ) {
	return (bool) preg_match( '/(dark|brand)/', $class );
};
?>
<section class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-48 pcl-flex-column pcl-gap-24">
	<h2 class="pcl-title-3 pcl-heading-on-light">Clases</h2>
	<p class="pcl-body-m pcl-body-on-light">Cada clase aplicada, tal como se ve en la web. Debajo de cada muestra, su nombre.</p>

	<?php if ( $groups['bg'] ) : ?>
		<h3 class="pcl-title-5 pcl-heading-on-light">Fondos</h3>
		<div class="fcb-guide-grid">
			<?php foreach ( $groups['bg'] as $class ) : ?>
				<?php $side = $on_dark( $class ) ? 'dark' : 'light'; ?>
				<div class="<?php echo esc_attr( $class ); ?> pcl-pad-24 pcl-rounded-m pcl-flex-column pcl-gap-8" style="border: 1px solid rgba(127,127,127,.25);">
					<p class="pcl-title-6 pcl-heading-on-<?php echo esc_attr( $side ); ?>">Título</p>
					<p class="pcl-body-s pcl-body-on-<?php echo esc_attr( $side ); ?>">Texto sobre este fondo.</p>
					<code class="pcl-body-s pcl-detail-on-<?php echo esc_attr( $side ); ?>">.<?php echo esc_html( $class ); ?></code>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $groups['colour'] ) : ?>
		<h3 class="pcl-title-5 pcl-heading-on-light">Colores de texto</h3>
		<div class="fcb-guide-grid">
			<?php foreach ( array( 'light', 'dark' ) as $side ) : ?>
				<div class="pcl-bg-<?php echo esc_attr( $side ); ?>-1 pcl-pad-24 pcl-rounded-m pcl-flex-column pcl-gap-8" style="border: 1px solid rgba(127,127,127,.25);">
					<?php foreach ( $groups['colour'] as $class ) : ?>
						<?php if ( false !== strpos( $class, '-on-' . $side ) ) : ?>
							<p class="pcl-body-m <?php echo esc_attr( $class ); ?>">Texto de ejemplo <code>.<?php echo esc_html( $class ); ?></code></p>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $groups['btn'] || $groups['link'] || $groups['badge'] ) : ?>
		<h3 class="pcl-title-5 pcl-heading-on-light">Botones, enlaces e insignias</h3>
		<div class="fcb-guide-grid">
			<?php foreach ( array( 'light', 'dark' ) as $side ) : ?>
				<div class="pcl-bg-<?php echo esc_attr( $side ); ?>-1 pcl-pad-24 pcl-rounded-m pcl-flex-column pcl-gap-16" style="border: 1px solid rgba(127,127,127,.25);">
					<?php foreach ( array_merge( $groups['btn'], $groups['link'], $groups['badge'] ) as $class ) : ?>
						<?php
						$is_dark = false !== strpos( $class, 'on-dark' );
						if ( ( 'dark' === $side ) !== $is_dark ) {
							continue;
						}
						$is_badge = 0 === strpos( $class, 'pcl-badge-' );
						$extra    = 'pcl-text-link' === $class ? ' pcl-link-on-' . $side : '';
						?>
						<div class="pcl-flex-column pcl-gap-4 pcl-flex-align-start">
							<?php if ( $is_badge ) : ?>
								<span class="<?php echo esc_attr( $class ); ?>">Insignia</span>
							<?php else : ?>
								<a class="<?php echo esc_attr( $class . $extra ); ?>" href="#main"><?php echo 0 === strpos( $class, 'pcl-btn-' ) ? 'Botón' : 'Enlace de texto'; ?></a>
							<?php endif; ?>
							<code class="pcl-body-s pcl-detail-on-<?php echo esc_attr( $side ); ?>">.<?php echo esc_html( $class ); ?></code>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $groups['box'] ) : ?>
		<h3 class="pcl-title-5 pcl-heading-on-light">Tarjetas, sombras y esquinas</h3>
		<div class="fcb-guide-grid">
			<?php foreach ( $groups['box'] as $class ) : ?>
				<div class="pcl-bg-light-1 pcl-pad-24 <?php echo esc_attr( $class ); ?>" style="<?php echo 0 === strpos( $class, 'pcl-rounded-' ) ? 'border: 1px solid rgba(127,127,127,.35);' : ''; ?>">
					<code class="pcl-body-s pcl-detail-on-light">.<?php echo esc_html( $class ); ?></code>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $groups['rest'] ) : ?>
		<details class="pcl-flex-column pcl-gap-16">
			<summary class="pcl-title-5 pcl-heading-on-light" style="cursor: pointer;">
				Más clases: espacios, flex, anchos y alineación (<?php echo esc_html( count( $groups['rest'] ) ); ?>)
			</summary>
			<ul class="fcb-guide-chips">
				<?php foreach ( $groups['rest'] as $class ) : ?>
					<li><code class="pcl-body-s pcl-body-on-light">.<?php echo esc_html( $class ); ?></code></li>
				<?php endforeach; ?>
			</ul>
		</details>
	<?php endif; ?>
</section>
<style>
.fcb-guide-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(14rem,1fr));gap:var(--pcl-size-16,1rem)}
.fcb-guide-chips{display:flex;flex-wrap:wrap;gap:.5rem;list-style:none;margin:1rem 0 0;padding:0}
.fcb-guide-chips li{margin:0;padding:.25rem .5rem;border:1px solid rgba(127,127,127,.3);border-radius:.375rem}
</style>
</main>
<?php
get_footer();