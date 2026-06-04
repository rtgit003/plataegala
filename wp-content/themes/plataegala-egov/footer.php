<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package PlataEgala
 */

// Get cached ACF fields (12 hours cache)
$footer_fields = plataegala_get_cached_acf_fields('option');
$footer_info = $footer_fields['info_subsol'] ?? '';
$project_partners = $footer_fields['parteneri_proiect'] ?? array();
$meniuri_subsol = $footer_fields['meniuri_subsol'] ?? array();
?>

	</main><!-- #main -->

	<footer id="colophon" class="site-footer bg-light text-black animate-on-scroll">
		<div class="container">
			<?php if( !empty($meniuri_subsol) && is_array( $meniuri_subsol) ) : ?>
			<div class="site-footer__nav row">
				<?php foreach( $meniuri_subsol as $item ) : ?>
					<div class="col-sm-6 col-lg-3">
						<div class="site-footer__menu">
							<h3 class="fw-bold"><?php echo esc_html($item['titlu_menu']); ?></h3>
							<?php echo wp_kses_post($item['continut_menu'])?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php endif;?>

			<?php if( !empty($footer_info) ) : ?>
				<p class="site-footer__info bg-white rounded-4 text-center"><?php echo wp_kses_post($footer_info); ?></p>
			<?php endif; ?>

			<?php if( !empty($project_partners) && is_array( $project_partners) ) : ?>
				<div class="site-footer__partners d-flex justify-content-center align-items-center">
					<?php foreach( $project_partners as $partner ) :
						$partner_logo  = $partner['logo_partener'] ? wp_get_attachment_image_url( $partner['logo_partener'], 'medium') : '';
						$partner_title = $partner['logo_partener'] ? get_the_title($partner['logo_partener']) : '';
						$partner_link  = $partner['link_partener'] ?? '';
						?>
						<a href="<?php echo esc_url( $partner_link ); ?>" class="d-block" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr($partner_title); ?>">
							<img src="<?php echo esc_url($partner_logo); ?>" alt="<?php echo esc_attr($partner_title); ?>" class="img-fluid">
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif;?>
		</div>

		<!-- copyright -->
		<div class="site-footer__copyright bg-black text-white">
			<div class="container">
				<div class="row align-items-center gy-2">
					<div class="col-lg-4">
						<span>&copy; <?php echo get_the_time('Y') . '. ' . __('Toate drepturile rezervate', THEME_DOMAIN); ?></span>
					</div>
					<div class="col-lg-4 text-lg-center site-footer__legal">
						<?php
						$privacy_url = function_exists( 'plataegala_privacy_page_url' ) ? plataegala_privacy_page_url() : '#';
						$terms_url   = function_exists( 'plataegala_terms_page_url' )   ? plataegala_terms_page_url()   : '#';
						?>
						<?php if ( $terms_url && $terms_url !== '#' ) : ?>
							<a href="<?php echo esc_url( $terms_url ); ?>" class="text-white"><?php _e( 'Termeni și condiții', THEME_DOMAIN ); ?></a>
						<?php endif; ?>
						<?php if ( $terms_url && $terms_url !== '#' && $privacy_url && $privacy_url !== '#' ) : ?>
							<span class="mx-2" aria-hidden="true">·</span>
						<?php endif; ?>
						<?php if ( $privacy_url && $privacy_url !== '#' ) : ?>
							<a href="<?php echo esc_url( $privacy_url ); ?>" class="text-white"><?php _e( 'Politica de confidențialitate', THEME_DOMAIN ); ?></a>
						<?php endif; ?>
					</div>
					<div class="col-lg-4 text-lg-end">
						<span>
							<?php _e('Dezvoltat de', THEME_DOMAIN); ?>
							<a href="<?php echo esc_url('https://rt.md'); ?>" target="_blank" rel="noopener"><?php echo 'RT Design Studio'; ?></a>
						</span>
					</div>
				</div>
			</div>
		</div>
	</footer><!-- #colophon -->
</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>
