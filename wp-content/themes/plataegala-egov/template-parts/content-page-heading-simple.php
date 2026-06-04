<?php
/**
 * Page Section -- Simple Template
 * with text and one image
 */

// Exit if accessed directly
if( !defined( 'ABSPATH') ) { exit; }

$page_id = $args['page_id'];
if( !$page_id ) {
	return;
}
$page_fields = plataegala_get_cached_acf_fields($page_id);
$titlul_intro_pagina = $page_fields['titlul_intro_pagina'] ?: get_the_title($page_id);
$descriere_intro_pagina = $page_fields['descriere_intro_pagina'] ?? '';
$page_featured_image = isset($page_fields['imagine_intro_pagina']) ? wp_get_attachment_image_url($page_fields['imagine_intro_pagina'], 'large') : '';
$text_evidentiat_intro = $page_fields['text_evidentiat_intro'] ?? '';
if( empty( $text_evidentiat_intro) ) {
	$mb = 'mb-0';
} else {
	$mb = '';
}
?>
<section class="page-heading page-heading--simple">
	<div class="container position-relative">
		<div class="page-heading__content d-flex align-items-center justify-content-between <?php echo esc_attr( $mb ); ?>">
			<div>
				<h1 class="fw-bold"><?php echo esc_html( $titlul_intro_pagina ); ?></h1>
				<?php echo wp_kses_post($descriere_intro_pagina); ?>
			</div>
			<?php if( !empty($page_featured_image) ) : ?>
				<div class="page-heading__illustration flex-shrink-0 position-relative">
					<img src="<?php echo esc_url( $page_featured_image ); ?>" alt="<?php echo esc_attr( $titlul_intro_pagina ); ?>" loading="lazy" class="img-fluid position-relative z-3">

					<div class="illustrations-overlay position-absolute">
						<div class="illustrations-overlay__ellipse ellipse-small">
							<svg width="56" height="56" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg">
								<circle cx="28" cy="28" r="28" fill="#DFF8FB"/>
							</svg>
						</div>
						<div class="illustrations-overlay__ellipse ellipse-big text-center">
							<svg width="302" height="302" viewBox="0 0 302 302" fill="none" xmlns="http://www.w3.org/2000/svg">
								<circle cx="151" cy="151" r="151" fill="#F6F3E8"/>
							</svg>
						</div>
						<div class="illustrations-overlay__ellipse ellipse-smaller text-end">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<circle cx="12" cy="12" r="12" fill="#DFF8FB"/>
							</svg>
						</div>
					</div>
				</div>
			<?php endif;?>
		</div>
		<?php if( !empty( $text_evidentiat_intro ) ) : ?>
			<div class="alert alert-info">
				<?php echo wp_kses_post($text_evidentiat_intro); ?>
			</div>
		<?php endif;?>
	</div>
</section>
