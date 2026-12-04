<?php
/**
 * Cabecera global: una sola para toda la web.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Saltar al contenido', 'fc-base' ); ?></a>
<header class="site-header pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-20">
	<a class="brand-name pcl-title-5 pcl-heading-on-light" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
	<input class="nav-toggle" type="checkbox" id="nav-toggle" aria-label="<?php esc_attr_e( 'Abrir menú', 'fc-base' ); ?>">
	<label class="nav-burger" for="nav-toggle"><span></span></label>
	<nav class="site-nav" aria-label="<?php esc_attr_e( 'Principal', 'fc-base' ); ?>">
		<?php
		fcb_region_open( 'wordpress', admin_url( 'nav-menus.php' ), 'name:menu-name', 'nav-region', __( 'Se edita en Menús de WordPress', 'fc-base' ) );
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav-list',
				'fallback_cb'    => false,
			)
		);
		fcb_region_close();

		fcb_button(
			'global.header.cta',
			array(
				'label'   => 'Cabecera: botón',
				'default' => array(
					'text' => 'Contacta',
					'url'  => home_url( '/#contacto' ),
				),
				'class'   => 'pcl-btn-solid',
			)
		);
		?>
	</nav>
</header>