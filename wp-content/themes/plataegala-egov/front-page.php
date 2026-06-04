<?php
get_header();
$page_id = get_the_ID();
$page_fields = plataegala_get_cached_acf_fields($page_id);

$fundal_video = $page_fields['fundal_video_intro'] ?? '';
$page_featured_image = has_post_thumbnail($page_id) ? get_the_post_thumbnail_url( $page_id, 'full' ) : '';
$mica_descriere_de_ce = $page_fields['mica_descriere_de_ce'] ?? '';
$linkuri_interne = $page_fields['linkuri_interne' ] ?? '';
$tipuri_utilizatori = $page_fields['tipuri_utilizatori' ] ?? '';
$pagini_reprezentative = $page_fields['pagini_reprezentative'] ?? '';
$descriere_calculator = $page_fields['descriere_calculator'] ?? '';
$imagine_calculator = $page_fields['imagine_calculator'] ?? '';
$calculator_link = $page_fields['pagina_calculator'] ?? '';
$statistici_group = $page_fields['statistici_group'] ?? '';
$resurse_group = $page_fields['resurse_group'] ?? '';
if( empty($mica_descriere_de_ce) ) {
	$container_padding = 'pt-4 pt-md-5';
} else {
	$container_padding = '';
}
?>

	<!-- Intro section -->
	<section class="intro-section position-relative overflow-hidden text-white">
		<?php if( !empty( $fundal_video ) ) {
			echo '<video autoplay muted loop class="intro-section__video lazy object-fit-cover position-absolute top-0 end-0 w-100 parallax-video" data-speed="0.2" poster="' . esc_url( $page_featured_image ) . '" preload="auto" loading="lazy" fetchpriority="high">';
			echo '<source data-src="' . esc_url( $fundal_video ) . '" type="video/mp4">';
			echo '</video>';
		} ?>

		<div class="container position-relative z-3">
			<div class="row">
				<div class="col-md-8 col-lg-6">
					<?php if( !empty( $page_fields['intro_descriere'] ) ) :
						echo wp_kses_post($page_fields['intro_descriere']);
					endif; ?>
				</div>
			</div>
		</div>
	</section>
	<!-- /Intro section -->

	<div class="container pb-md-4 <?php echo esc_attr( $container_padding ); ?>">
		<div class="info-main bg-white border rounded-4 mb-4 position-relative z-3">
			<?php if( !empty( $mica_descriere_de_ce ) ) : ?>
				<!-- Short description section -->
				<div class="info-section info-section--internal-pages">
					<?php echo wp_kses_post($mica_descriere_de_ce); ?>
				</div>
				<!-- /Short description section -->
			<?php endif; ?>

			<?php if( !empty($pagini_reprezentative) && is_array( $pagini_reprezentative ) ) :
				$section_title = $page_fields['titlu_sectiune_pentru_cine'] ?? '';
				$section_subtitle = $page_fields['subtitlu_sectiune_pentru_cine'] ?? '';
				?>
				<div class="info-main__intro px-4 px-md-5">
					<?php if( !empty($section_title) ) : ?>
						<h2 class="info-section__title display-3"><?php echo esc_html( $section_title ); ?></h2>
					<?php endif; ?>
					<?php if( !empty($section_subtitle) ) : ?>
						<p><?php echo wp_kses_post($section_subtitle); ?></p>
					<?php endif; ?>
				</div>
				<div class="row">
					<?php
						foreach( $pagini_reprezentative as $page_item ) {
							get_template_part( 'template-parts/content', 'representative-page', array( 'page' => $page_item) );
						}
					?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if( !empty($statistici_group) || !empty($resurse_group) ) : ?>
		<!-- Statistics and resources section -->
		<div class="container mb-4 mb-sm-5">
			<?php if( !empty($statistici_group) ) :
				$descriere_statistici = $statistici_group['descriere_statistici'] ?? '';
				$iconita_statistici = $statistici_group['iconita_statistici'] ? wp_get_attachment_image_url( $statistici_group[ 'iconita_statistici'], 'medium') : '';
				$link_pagina = $statistici_group['link_pagina'] ?? '';
				$link_pagina_title = $link_pagina ? $link_pagina['title'] : __('Accesează statisticile', THEME_DOMAIN);
				?>
				<div class="info-section info-section--statistics p-0 mb-3 mb-sm-5">
					<div class="row">
						<?php if( !empty( $iconita_statistici ) ) : ?>
							<div class="col-md-4 col-sm-6 mb-3 mb-sm-4 mb-lg-0">
								<img src="<?php echo esc_url( $iconita_statistici ); ?>" alt="Statisticile nationale" class="img-fluid mockup-img">
							</div>
						<?php endif; ?>
						<div class="col-md-8 ps-lg-4 pe-lg-5">
							<?php echo wp_kses_post($descriere_statistici); ?>
							<?php if( !empty( $link_pagina ) ) : ?>
								<a href="<?php echo esc_url( $link_pagina['url'] ); ?>" class="btn btn-info btn-lg rounded-5">
									<span><?php echo esc_html( $link_pagina_title ); ?></span>
								</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<?php if( !empty($resurse_group) ) :
				$descriere_resurse = $resurse_group['descriere_resurse'] ?? '';
				$iconita_resurse = $resurse_group['iconita_resurse'] ? wp_get_attachment_image_url( $resurse_group[ 'iconita_resurse'], 'medium') : '';
				$link_pagina = $resurse_group['link_pagina'] ?? '';
				$link_pagina_title = $link_pagina ? $link_pagina['title'] : __('Accesează resursele', THEME_DOMAIN);
				?>
				<div class="info-section info-section--statistics p-0 mb-3 mb-sm-5">
					<div class="row align-items-center">
						<?php if( !empty( $iconita_resurse ) ) : ?>
							<div class="col-md-4 mb-3 mb-sm-4 mb-lg-0">
								<img src="<?php echo esc_url( $iconita_resurse ); ?>" alt="Statisticile nationale" class="img-fluid mockup-img">
							</div>
						<?php endif; ?>
						<div class="col-md-8 ps-lg-4 pe-lg-5">
							<?php echo wp_kses_post($descriere_resurse); ?>
							<?php if( !empty( $link_pagina ) ) : ?>
								<a href="<?php echo esc_url( $link_pagina['url'] ); ?>" class="btn btn-info btn-lg rounded-5">
									<span><?php echo esc_html( $link_pagina_title ); ?></span>
								</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<!-- /Statistics and resources section -->
	<?php endif; ?>

	<?php if( !empty( $descriere_calculator ) || !empty( $imagine_calculator ) || !empty( $calculator_link )) : ?>
	<!-- Calculator section -->
	<div class="container">
		<div class="calculator-section bg-info mb-3 mb-sm-5 px-3 px-sm-5 px-xl-0 py-sm-5 py-4 rounded-5">
			<div class="row align-items-center">
				<div class="col-lg-8 mb-0 mb-sm-4 mb-lg-0 pe-lg-5">
					<div class="calculator-section__content px-lg-5">
						<?php echo wp_kses_post($descriere_calculator); ?>

						<?php if( !empty( $calculator_link ) ) :
							$link_title = $calculator_link['title'] ?? __('Deschide calculatorul', THEME_DOMAIN);
							?>
							<a href="<?php echo esc_url( $calculator_link['url'] );?>" class="btn btn-primary btn-lg rounded-5">
								<span><?php echo esc_html__( $link_title ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				</div>

				<?php if( !empty( $imagine_calculator ) ) :
					$imagine_calculator_url = wp_get_attachment_image_url( $imagine_calculator, 'full' );
					?>
					<div class="col-lg-4 ps-lg-0">
						<img src="<?php echo esc_url( $imagine_calculator_url ); ?>" alt="calculator preview" class="img-fluid">
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<!-- /Calculator section -->
	<?php endif; ?>



<?php
get_footer();
