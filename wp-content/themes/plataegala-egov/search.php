<?php
/**
 * The template for displaying search results pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/#search-result
 *
 * @package PlataEgala
 */

get_header();
?>

	<div class="container mb-3 mb-md-5">

		<?php if ( have_posts() ) : ?>

			<div class="page-heading page-heading--simple">
				<h1 class="page-title fw-bold mb-3 mb-md-4">
					<?php
					/* translators: %s: search query. */
					printf( esc_html__( 'Rezultatele căutării pentru: %s', 'plataegala' ), '<span>' . get_search_query() . '</span>' );
					?>
				</h1>
			</div><!-- .page-header -->

			<div class="accordion animate-on-scroll mb-4" id="searchResultsAccordion">
				<?php
				/* Start the Loop */
				while ( have_posts() ) :
					the_post();

					/**
					 * Run the loop for the search to output the results.
					 * If you want to overload this in a child theme then include a file
					 * called content-search.php and that will be used instead.
					 */
					get_template_part( 'template-parts/content', 'search' );

				endwhile;
				?>
			</div>

			<?php
			bootstrap_pagination();
		else :

			get_template_part( 'template-parts/content', 'none' );

		endif;
		?>

	</div><!-- #main -->

<?php
get_footer();
