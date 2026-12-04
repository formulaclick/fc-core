<?php
/**
 * Página 404.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="pcl-bg-light-1 pcl-boxed-s pcl-pad-tb-128 pcl-flex-column pcl-gap-24 pcl-text-center">
	<h1 class="pcl-title-2 pcl-heading-on-light"><?php fcb_text( 'global.404.title', array( 'label' => '404: titular', 'default' => 'No encontramos esta página' ) ); ?></h1>
	<?php fcb_richtext( 'global.404.text', array( 'label' => '404: texto', 'default' => 'Puede que el enlace haya cambiado. Vuelve al inicio y sigue desde allí.', 'class' => 'pcl-body-l pcl-body-on-light' ) ); ?>
	<div class="pcl-flex-row pcl-flex-justify-center">
		<?php fcb_button( 'global.404.cta', array( 'label' => '404: botón', 'default' => array( 'text' => 'Volver al inicio', 'url' => home_url( '/' ) ), 'class' => 'pcl-btn-solid' ) ); ?>
	</div>
</main>
<?php
get_footer();