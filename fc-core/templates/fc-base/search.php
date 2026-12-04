<?php
/**
 * Resultados de búsqueda.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-80 pcl-flex-column pcl-gap-32">
	<h1 class="pcl-title-2 pcl-heading-on-light">
		<?php fcb_text( 'global.search.title', array( 'label' => 'Búsqueda: titular', 'default' => 'Resultados de búsqueda' ) ); ?>
	</h1>
	<?php get_search_form(); ?>
	<?php if ( have_posts() ) : ?>
		<div class="pcl-flex-column pcl-gap-24">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article class="pcl-card pcl-pad-24 pcl-flex-column pcl-gap-8">
					<h2 class="pcl-title-5 pcl-heading-on-light"><a class="pcl-text-link pcl-link-on-light" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="pcl-body-m pcl-body-on-light"><?php the_excerpt(); ?></div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<?php fcb_richtext( 'global.search.empty', array( 'label' => 'Búsqueda: sin resultados', 'default' => 'No hemos encontrado nada con esa búsqueda. Prueba con otras palabras.', 'class' => 'pcl-body-m pcl-body-on-light' ) ); ?>
	<?php endif; ?>
</main>
<?php
get_footer();