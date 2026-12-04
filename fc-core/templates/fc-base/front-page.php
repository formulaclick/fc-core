<?php
/**
 * Portada. Se sustituye en cada web por el diseño del prototipo aprobado.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<section class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-128 pcl-flex-column pcl-gap-24">
		<p class="pcl-sub-title pcl-subtitle-on-light"><?php fcb_text( 'home.hero.subtitle', array( 'label' => 'Hero: antetítulo', 'default' => 'Tema base FC Pencilino' ) ); ?></p>
		<h1 class="pcl-title-1 pcl-heading-on-light"><?php fcb_text( 'home.hero.title', array( 'label' => 'Hero: titular', 'default' => 'Esta portada se sustituye por el prototipo aprobado', 'max_length' => 90 ) ); ?></h1>
		<?php fcb_richtext( 'home.hero.description', array( 'label' => 'Hero: descripción', 'default' => 'El tema ya trae las funciones seguras de Pencilino, el framework LWPR con prefijo pcl- y las plantillas que Pencilino exige.', 'class' => 'pcl-body-l pcl-body-on-light' ) ); ?>
		<div class="pcl-flex-row pcl-flex-wrap pcl-gap-16">
			<?php fcb_button( 'home.hero.cta', array( 'label' => 'Hero: botón principal', 'default' => array( 'text' => 'Contacta', 'url' => home_url( '/#contacto' ) ), 'class' => 'pcl-btn-solid' ) ); ?>
		</div>
	</section>
</main>
<?php
get_footer();