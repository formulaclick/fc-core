<?php
/**
 * Plantilla de página por defecto (legales y páginas de texto).
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
<?php
while ( have_posts() ) :
	the_post();
	?>
	<article class="pcl-bg-light-1 pcl-boxed-s pcl-pad-tb-80 pcl-flex-column pcl-gap-32">
		<h1 class="pcl-title-2 pcl-heading-on-light"><?php the_title(); ?></h1>
		<div class="prose pcl-body-on-light"><?php the_content(); ?></div>
	</article>
<?php endwhile; ?>
</main>
<?php
get_footer();