<?php
/**
 * Pie global: uno solo para toda la web.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;
?>
<footer class="site-footer pcl-bg-dark-1 pcl-body-on-dark pcl-boxed-m pcl-pad-tb-64 pcl-flex-column pcl-gap-24">
	<?php
	fcb_region_open( 'wordpress', admin_url( 'nav-menus.php' ), 'name:menu-name', 'nav-region', __( 'Se edita en Menús de WordPress', 'fc-base' ) );
	wp_nav_menu(
		array(
			'theme_location' => 'footer',
			'container'      => false,
			'menu_class'     => 'footer-nav',
			'fallback_cb'    => false,
			'depth'          => 1,
		)
	);
	fcb_region_close();
	?>
	<p class="pcl-body-s pcl-detail-on-dark">
		<?php fcb_text( 'global.footer.legal', array( 'label' => 'Pie: texto legal', 'default' => '© ' . gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) ) ); ?>
	</p>
</footer>
<?php wp_footer(); ?>
</body>
</html>