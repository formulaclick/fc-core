<?php
/**
 * Página de mantenimiento o «Próximamente».
 *
 * La lógica (modo, código de respuesta, quién la ve) está en maintenance.php y
 * los ajustes en «Ajustes de la web». Funciona con cualquier tema: el diseño
 * (maintenance.css) usa las variables de LWPR si el tema las carga y, si no,
 * colores neutros y fuentes del sistema. El tema puede tener su propia versión
 * en fc-core/mantenimiento.php. El body lleva is-maintenance o is-coming-soon
 * según el modo.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

$fcc_title = fcc_maintenance_title();
$fcc_text  = fcc_maintenance_text();
$fcc_mode  = 'maintenance' === fcc_maintenance_mode() ? 'is-maintenance' : 'is-coming-soon';

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class( array( 'fcc-maintenance-page', $fcc_mode ) ); ?>>
<?php wp_body_open(); ?>

<main class="fcc-maintenance">
	<div class="fcc-maintenance__card">
		<div class="fcc-maintenance__brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_kses_post( get_custom_logo() ); ?>
			<?php else : ?>
				<span class="fcc-maintenance__name"><?php bloginfo( 'name' ); ?></span>
			<?php endif; ?>
		</div>
		<p class="fcc-maintenance__eyebrow"><?php echo esc_html( fcc_maintenance_eyebrow() ); ?></p>
		<h1 class="fcc-maintenance__title"><?php echo esc_html( $fcc_title ); ?></h1>
		<p class="fcc-maintenance__text"><?php echo nl2br( esc_html( $fcc_text ) ); ?></p>
	</div>
</main>

<?php wp_footer(); ?>
</body>
</html>
