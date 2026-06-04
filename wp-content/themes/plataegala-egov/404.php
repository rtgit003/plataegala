<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @link https://codex.wordpress.org/Creating_an_Error_404_Page
 *
 * @package PlataEgala
 */

get_header();
$search_form_args = array(
	'aria_label' => '404 Search Form',

)
?>

	<section class="error-404 not-found">
		<div class="container text-center">
			<span class="error-nr fw-bold d-inline-flex align-items-center justify-content-center mx-auto">404</span>
			<h1 class="page-title fw-bold">
				<?php esc_html_e( 'Ups! Această pagină lipsește din ecuație.', THEME_DOMAIN ); ?>
			</h1>

			<div class="page-content">
				<div class="row justify-content-center">
					<div class="col-lg-10">
						<p class="mb-3 mb-md-4"><?php esc_html_e( 'Se pare că ai dat peste un „decalaj” digital. Spre deosebire de diferențele de remunerare de gen – care sunt o realitate – această eroare poate fi rezolvată ușor. Încearcă să cauți informația dorită mai jos.', THEME_DOMAIN ); ?></p>

						<div class="form-wrapper">
							<label class="fw-bold mb-2"><?php esc_html_e('Ce informații cauți astăzi?', THEME_DOMAIN ); ?></label>
							<?php get_search_form($search_form_args); ?>
						</div>
					</div>
				</div>

				<div class="actions row">
					<div class="col-md-4">
						<a href="<?php echo esc_url(home_url()); ?>" class="btn btn-info btn-lg w-100 justify-content-center">
							<span><?php _e('Pagina principală', THEME_DOMAIN ); ?></span>
						</a>
					</div>
					<div class="col-md-4">
						<a href="<?php echo esc_url(home_url('/calculator-salarial/')); ?>" class="btn btn-info btn-lg w-100 justify-content-center">
							<span><?php _e('Calculator salarial', THEME_DOMAIN ); ?></span>
						</a>
					</div>
					<div class="col-md-4">
						<a href="<?php echo esc_url(home_url('/contacte-utile/')); ?>" class="btn btn-info btn-lg w-100 justify-content-center">
							<span><?php _e('Contacte', THEME_DOMAIN ); ?></span>
						</a>
					</div>
				</div>
			</div><!-- .page-content -->
		</div>
	</section><!-- .error-404 -->

<?php
get_footer();
