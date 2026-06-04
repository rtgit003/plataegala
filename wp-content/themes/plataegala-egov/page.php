<?php
/**
 * The template for displaying all pages
 *
 * This is the template that displays all pages by default.
 * Please note that this is the WordPress construct of pages
 * and that other 'pages' on your WordPress site may use a
 * different template.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package PlataEgala
 */

get_header();
$page_id = get_the_ID();

$heading_type = get_field('tip_intro_pagina', $page_id);
if( $heading_type == 'media' ) {
	get_template_part('template-parts/content', 'page-heading-media', array('page_id' => $page_id));
} else {
	get_template_part('template-parts/content', 'page-heading-simple', array('page_id' => $page_id));
}
?>

	<div class="container">

		<?php
		while ( have_posts() ) :
			the_post();

			get_template_part( 'template-parts/content', 'page' );
		endwhile; // End of the loop.
		?>

	</div>

<?php
get_footer();
