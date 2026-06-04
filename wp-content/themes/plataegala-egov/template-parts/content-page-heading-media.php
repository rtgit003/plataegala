<?php
/**
 * Page Section Hero Template
 */

// Exit if accessed directly
if( !defined( 'ABSPATH') ) { exit; }

$page_id = $args['page_id'];
if( !$page_id ) {
	return;
}
$page_fields = plataegala_get_cached_acf_fields($page_id);
$titlul_intro_pagina = $page_fields['titlul_intro_pagina'] ?: get_the_title($page_id);
$descriere_intro_pagina = $page_fields['descriere_intro_pagina'] ?: '';
$fundal_video = $page_fields['fundal_video'] ?: '';
$page_featured_image = has_post_thumbnail($page_id) ? get_the_post_thumbnail_url( $page_id, 'full' ) : '';

?>
<section class="page-heading page-heading--media text-white position-relative overflow-hidden d-flex align-items-center">
	<?php if( !empty( $fundal_video ) ) {
		echo '<video autoplay muted loop class="intro-section__video lazy object-fit-cover position-absolute top-0 end-0 w-100 parallax-video" data-speed="0.2" poster="' . esc_url( $page_featured_image ) . '" preload="auto" loading="lazy" fetchpriority="high">';
		echo '<source data-src="' . esc_url( $fundal_video ) . '" type="video/mp4">';
		echo '</video>';
	} ?>
	<div class="container position-relative z-3">
		<div class="row">
			<div class="col-lg-7 col-md-9 pe-lg-0">
				<h1 class="fw-bold"><?php echo esc_html( $titlul_intro_pagina ); ?></h1>
				<?php echo wp_kses_post($descriere_intro_pagina); ?>
			</div>
		</div>
	</div>
</section>
