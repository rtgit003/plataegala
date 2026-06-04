<?php
/**
 * Template part for displaying results in search pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package PlataEgala
 */

?>

<div class="accordion-item">
	<div class="accordion-header d-flex justify-content-between align-items-center">
		<?php the_title( sprintf( '<h4 class="accordion-title fw-bold"><a href="%s" rel="bookmark">', esc_url( get_permalink() ) ), '</a></h4>' ); ?>
		<a href="<?php echo esc_url( get_permalink() ); ?>" class="btn btn-info btn-lg rounded-5 ">
			<span><?php _e('Vezi detalii', THEME_DOMAIN); ?></span>
		</a>
	</div>
</div>

