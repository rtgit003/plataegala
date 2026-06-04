<?php
/**
 * Template part for displaying representative page content in front-page.php
 *
 * @package PlataEgala
 */

// Exit if accessed directly.
if( !defined( 'ABSPATH') ) { exit; }

$page = $args['page'];
if( !$page ) {
	return;
}

$titlu_pagina = $page['titlu_pagina'] ?? '';
$link_pagina = $page['link_pagina'] ?? '';
$descriere_pagina = $page['descriere_pagina'] ?? '';
$iconita_pagina = $page['iconita_pagina'] ?? '';
?>
<!-- Representative page -->
<div class="col-lg-6">
	<div class="info-section info-section--representative-page z-3 position-relative">
		<h2 class="info-section__title ms-0 ms-md-3"><?php echo esc_html( $titlu_pagina ); ?></h2>

		<div class="d-flex flex-column-reverse flex-md-row align-items-md-center gap-4 px-md-3">
			<div>
				<?php echo wp_kses_post($descriere_pagina); ?>
				<?php if( !empty( $link_pagina ) ) :
					$btn_txt = $link_pagina['title'] ?? __('Află mai multe', THEME_DOMAIN);
					?>
					<a href="<?php echo esc_url( $link_pagina['url'] ); ?>" class="btn btn-primary btn-lg rounded-5">
						<span><?php echo esc_html($btn_txt); ?></span>
					</a>
				<?php endif; ?>
			</div>
			<?php if( !empty( $iconita_pagina ) ) : ?>
				<div>
					<img src="<?php echo esc_url( $iconita_pagina ); ?>" alt="<?php echo esc_attr( $titlu_pagina );?>" class="w-100 h-100 object-fit-contain mockup-img">
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
<!-- End Representative page -->
