<?php
/**
 * Template part for displaying a message that posts cannot be found
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package PlataEgala
 */

?>

<section class="no-results not-found">
	<div class="page-heading page-heading--simple">
		<h1 class="page-title fw-bold"><?php esc_html_e( 'Nu s-a găsit nimic', 'plataegala' ); ?></h1>
	</div><!-- .page-header -->

	<div class="page-content mb-3 mb-md-5">
		<?php
		if ( is_home() && current_user_can( 'publish_posts' ) ) :

			printf(
				'<p>' . wp_kses(
					/* translators: 1: link to WP admin new post page. */
					__( 'Ready to publish your first post? <a href="%1$s">Get started here</a>.', 'plataegala' ),
					array(
						'a' => array(
							'href' => array(),
						),
					)
				) . '</p>',
				esc_url( admin_url( 'post-new.php' ) )
			);

		elseif ( is_search() ) :
			?>

			<p class="mb-3 mb-md-4"><?php esc_html_e( 'Ne pare rău, dar nimic nu s-a potrivit cu termenii căutați. Vă rugăm să încercați din nou cu alte cuvinte cheie.', 'plataegala' ); ?></p>
			<?php
			get_search_form();

		else :
			?>

			<p class="mb-3 mb-md-4"><?php esc_html_e( 'Se pare că nu găsim ceea ce căutați. Poate că o căutare vă poate ajuta.', 'plataegala' ); ?></p>
			<?php
			get_search_form();

		endif;
		?>
	</div><!-- .page-content -->
</section><!-- .no-results -->
