<?php
/**
 * Plantilla de reserva. Cada página real tiene su plantilla.
 *
 * @package fc-base
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-80 pcl-flex-column pcl-gap-32">
	<h1 class="pcl-title-2 pcl-heading-on-light"><?php echo is_home() ? esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) ) : wp_kses_post( get_the_archive_title() ); ?></h1>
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
	<?php endif; ?>
</main>
<?php
get_footer();