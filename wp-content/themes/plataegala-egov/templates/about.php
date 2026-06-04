<?php
/**
 * Template Name: About
 * Template Post Type: page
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
$page_fields = plataegala_get_cached_acf_fields($page_id);
$about_intro_title = $page_fields['titlu_sectiune_intro'] ?? '';
$about_intro_icon = $page_fields['iconita_sectiune_intro'] ?? '';
$about_intro_differences = $page_fields['diferente_intro'] ?? '';
$about_platform = $page_fields['despre_platforma'] ?? '';
$notiuni_platforma = $page_fields['notiuni_platforma'] ?? '';
$parteneri_platforma = $page_fields['parteneri_platforma'] ?? '';
$titlu_sectiune_prezentare = $page_fields['titlu_sectiune_presentare'] ?? '';
$descriere_sectiune_prezentare = $page_fields['descriere_sectiune_prezentare'] ?? '';
$link_video_prezentare = $page_fields['link_video'] ?? '';
?>

<div class="container pt-4 pt-md-5">

	<div class="info-main bg-white border rounded-4 mb-4 position-relative z-3 mt-0">
		<?php if ( !empty( $about_intro_differences ) && is_array( $about_intro_differences ) ) : ?>
			<div class="info-section info-section--differences">

				<h2 class="info-section__title fw-bold"><?php echo esc_html( $about_intro_title ); ?></h2>

				<?php if( !empty( $about_intro_icon ) ) : ?>
					<span class="info-section__icon position-absolute">
						<img src="<?php echo esc_url( $about_intro_icon ); ?>" alt="<?php echo esc_attr( $about_intro_title );?>" class="w-100 h-100 object-fit-contain">
					</span>
				<?php endif; ?>

				<div class="row align-items-center">
					<?php foreach( $about_intro_differences as $item ) : ?>
					<div class="col-md-6 mb-3 mb-md-4">
						<div class="internal-page-link d-flex align-items-center">
							<span class="icon bg-light d-inline-flex align-items-center justify-content-center rounded-3">
								<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M10.0003 1.66666C5.40535 1.66666 1.66699 5.40502 1.66699 9.99999C1.66699 14.595 5.40535 18.3333 10.0003 18.3333C14.5953 18.3333 18.3337 14.595 18.3337 9.99999C18.3337 5.40502 14.5953 1.66666 10.0003 1.66666ZM10.0003 2.91666C13.9197 2.91666 17.0837 6.08057 17.0837 9.99999C17.0837 13.9194 13.9197 17.0833 10.0003 17.0833C6.0809 17.0833 2.91699 13.9194 2.91699 9.99999C2.91699 6.08057 6.0809 2.91666 10.0003 2.91666ZM9.99056 5.82437C9.82494 5.82696 9.66712 5.89518 9.55177 6.01404C9.43641 6.13291 9.37295 6.2927 9.37533 6.45832V10.625C9.37415 10.7078 9.38946 10.79 9.42034 10.8669C9.45122 10.9437 9.49707 11.0137 9.55523 11.0727C9.61338 11.1317 9.68267 11.1785 9.75908 11.2105C9.83549 11.2424 9.9175 11.2589 10.0003 11.2589C10.0832 11.2589 10.1652 11.2424 10.2416 11.2105C10.318 11.1785 10.3873 11.1317 10.4454 11.0727C10.5036 11.0137 10.5494 10.9437 10.5803 10.8669C10.6112 10.79 10.6265 10.7078 10.6253 10.625V6.45832C10.6265 6.37467 10.6109 6.29163 10.5794 6.21412C10.5479 6.13661 10.5012 6.06621 10.442 6.00709C10.3828 5.94797 10.3124 5.90133 10.2348 5.86995C10.1573 5.83856 10.0742 5.82306 9.99056 5.82437ZM10.0003 12.5C9.77931 12.5 9.56735 12.5878 9.41107 12.7441C9.25479 12.9003 9.16699 13.1123 9.16699 13.3333C9.16699 13.5543 9.25479 13.7663 9.41107 13.9226C9.56735 14.0789 9.77931 14.1667 10.0003 14.1667C10.2213 14.1667 10.4333 14.0789 10.5896 13.9226C10.7459 13.7663 10.8337 13.5543 10.8337 13.3333C10.8337 13.1123 10.7459 12.9003 10.5896 12.7441C10.4333 12.5878 10.2213 12.5 10.0003 12.5Z" fill="black"/>
								</svg>
							</span>
							<div>
								<span><?php echo wp_kses_post($item['descriere']); ?></span>
							</div>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( !empty( $notiuni_platforma ) && is_array( $notiuni_platforma ) ) :
			$section_title = $page_fields['tiltu_sectiune_notiuni'] ?? '';
			$section_subtitle = $page_fields['subtiltu_sectiune_notiuni'] ?? '';
			$items_count = count( $notiuni_platforma );
			if ( $items_count === 3 ) {
				$col_class = 'col-12 col-md-4';
			} elseif ( $items_count === 2 ) {
				$col_class = 'col-12 col-md-6';
			} else {
				$col_class = 'col-12';
			}
			?>
			<div class="info-main__intro px-4 px-md-5">
				<?php if( !empty( $section_title ) ) : ?>
					<h2 class="fw-bold mb-3"><?php echo esc_html( $section_title ); ?></h2>
				<?php endif; ?>
				<?php if( !empty($section_subtitle) ) : ?>
					<p class="mb-0"><?php echo wp_kses_post($section_subtitle); ?></p>
				<?php endif; ?>
			</div>

			<div class="info-section info-section--about-platform">
				<div class="row">
					<?php foreach ( $notiuni_platforma as $item ) : ?>
						<div class="<?php echo esc_attr( $col_class ); ?>">
							<h3 class="fw-bold"><?php echo esc_html( $item['titlu_notiune'] ); ?></h3>
							<p class="mb-3"><?php echo wp_kses_post($item['descriere_notiune']); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<?php if( !empty( $about_platform ) && is_array( $about_platform ) ) :
		$about_law = $about_platform['explicatie_lege'] ?? '';
		$platform_description = $about_platform['descriere_platforma'] ?? '';
		$main_col_class = $platform_description ? 'col-md-6' : 'col-12';
		?>
		<div class="info-section info-section--about-platform bg-white position-relative z-3 rounded-4 mb-4 border">
			<div class="row">
				<?php if( !empty( $about_law ) ) : ?>
					<div class="<?php echo esc_attr($main_col_class); ?>">
						<?php echo wp_kses_post($about_law); ?>
					</div>
				<?php endif; ?>
				<?php if( !empty( $platform_description ) ) : ?>
					<div class="col-md-6">
						<?php echo wp_kses_post($platform_description); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if( !empty( $titlu_sectiune_prezentare ) || !empty( $descriere_sectiune_prezentare ) || !empty( $link_video_prezentare ) ) : ?>
		<!-- Video presentation section -->
		<div class="info-section info-section--video-presentation bg-white position-relative z-3 rounded-4 mb-4 border">
			<div class="row align-items-center">
				<div class="col-lg-4 mb-3 mb-sm-4 mb-lg-0">
					<?php if( !empty( $titlu_sectiune_prezentare ) ) : ?>
						<h2 class="info-section__title"><?php echo esc_html( $titlu_sectiune_prezentare ); ?></h2>
					<?php endif; ?>
					<?php if( !empty( $descriere_sectiune_prezentare ) ) {
						echo wp_kses_post($descriere_sectiune_prezentare);
					} ?>
				</div>
				<div class="col-lg-8">
					<?php
					if ( !empty( $link_video_prezentare ) ) {
						$video_ID = plataegala_get_youtube_video_id($link_video_prezentare);
						?>
						<div id="videoPresentation" class="video-presentation rounded-4 h-100 overflow-hidden" data-video-id="<?php echo $video_ID; ?>"></div>
					<?php } ?>
				</div>
			</div>
		</div>
		<!-- /.Video presentation section -->
	<?php endif; ?>

	<?php if( !empty($parteneri_platforma) && is_array( $parteneri_platforma ) ) :
		$tiltu_sectiune_parteneri = $page_fields['tiltu_sectiune_parteneri'] ?? __('Parteneri', THEME_DOMAIN);
		$subtiltu_sectiune_parteneri = $page_fields['subtiltu_sectiune_parteneri'] ?? '';
		$info_adaugatoare_parteneri = $page_fields['info_adaugatoare_parteneri'] ?? '';
		?>
		<div class="partners-section rounded-4 mb-4 mb-md-5 border">
			<h2 class="text-center fw-bold lh-1"><?php echo esc_html($tiltu_sectiune_parteneri); ?></h2>
			<?php if( !empty($subtiltu_sectiune_parteneri) ) : ?>
				<p class="text-center"><?php echo wp_kses_post($subtiltu_sectiune_parteneri); ?></p>
			<?php endif; ?>

			<div class="partners-section__wrapper d-flex flex-wrap align-items-center">
				<?php foreach( $parteneri_platforma as $item ) :
					$logo = $item['logo_partener'] ? wp_get_attachment_image_url( $item['logo_partener'], 'medium') : '';
					$link = $item['link_partener'] ?? '';
					?>
					<div class="partners-section__item">
						<a href="<?php echo esc_url($link); ?>" class="d-block text-center" target="_blank">
							<img src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr(get_the_title($item['logo_partener'])); ?>" class="img-fluid w-100">
						</a>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if( !empty($info_adaugatoare_parteneri) ) : ?>
				<p class="text-center"><?php echo wp_kses_post($info_adaugatoare_parteneri); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>

<?php
get_footer();
