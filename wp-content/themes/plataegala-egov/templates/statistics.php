<?php
/**
 * Template Name: Statistics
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
$titlu_grafic 	  = $page_fields['titlu_grafic'] ?: '';
$subtitlu_grafic  = $page_fields['subtitlu_grafic'] ?: '';
$descriere_grafic = $page_fields['descriere_grafic'] ?: '';
$sursa_datelor    = $page_fields['sursa_datelor'] ?: '';
$titlu_tabel 	  = $page_fields['titlu_tabel'] ?: '';
$subtitlu_tabel  = $page_fields['subtitlu_tabel'] ?: '';
$descriere_tabel = $page_fields['descriere_tabel'] ?: '';
?>

<div class="container pt-0 pt-md-5">
	<?php if( !empty($titlu_grafic) || !empty( $titlu_tabel ) ) : ?>
		<ul class="nav nav-underline" role="tablist">
			<?php if( !empty($titlu_grafic) ) : ?>
				<li class="nav-item" role="presentation">
					<button class="nav-link d-inline-flex align-items-center justify-content-center active fw-bold" id="chart-tab" data-bs-toggle="tab" data-bs-target="#chart-tab-pane" type="button" role="tab" aria-controls="chart-tab-pane" aria-selected="true">
						<span class="icon">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M11.9882 1.48926C11.7895 1.49236 11.6001 1.57423 11.4617 1.71686C11.3232 1.8595 11.2471 2.05125 11.2499 2.25V3H3.24994H2.24994C2.15056 2.99859 2.05188 3.01696 1.95966 3.05402C1.86743 3.09108 1.78349 3.1461 1.71271 3.21588C1.64194 3.28566 1.58573 3.36882 1.54737 3.46051C1.50901 3.5522 1.48926 3.65061 1.48926 3.75C1.48926 3.84939 1.50901 3.9478 1.54737 4.03949C1.58573 4.13118 1.64194 4.21434 1.71271 4.28412C1.78349 4.3539 1.86743 4.40892 1.95966 4.44598C2.05188 4.48304 2.15056 4.50141 2.24994 4.5H2.49994V15.25C2.49994 16.7599 3.74005 18 5.24994 18H8.28705L6.57904 21.415C6.5323 21.5034 6.50369 21.6003 6.49491 21.6998C6.48613 21.7994 6.49735 21.8998 6.52791 21.995C6.55847 22.0902 6.60775 22.1783 6.67286 22.2542C6.73796 22.33 6.81758 22.3921 6.90704 22.4368C6.99649 22.4815 7.09396 22.5078 7.19374 22.5142C7.29351 22.5207 7.39356 22.5071 7.48802 22.4743C7.58247 22.4416 7.66942 22.3902 7.74375 22.3234C7.81807 22.2565 7.87829 22.1754 7.92084 22.085L9.96283 18H14.037L16.079 22.085C16.1216 22.1754 16.1818 22.2565 16.2561 22.3234C16.3305 22.3902 16.4174 22.4416 16.5119 22.4743C16.6063 22.5071 16.7064 22.5207 16.8061 22.5142C16.9059 22.5078 17.0034 22.4815 17.0928 22.4368C17.1823 22.3921 17.2619 22.33 17.327 22.2542C17.3921 22.1783 17.4414 22.0902 17.472 21.995C17.5025 21.8998 17.5137 21.7994 17.505 21.6998C17.4962 21.6003 17.4676 21.5034 17.4208 21.415L15.7128 18H18.7499C20.2598 18 21.4999 16.7599 21.4999 15.25V4.5H21.7499C21.8493 4.50141 21.948 4.48304 22.0402 4.44598C22.1324 4.40892 22.2164 4.3539 22.2872 4.28412C22.3579 4.21434 22.4141 4.13118 22.4525 4.03949C22.4909 3.9478 22.5106 3.84939 22.5106 3.75C22.5106 3.65061 22.4909 3.5522 22.4525 3.46051C22.4141 3.36882 22.3579 3.28566 22.2872 3.21588C22.2164 3.1461 22.1324 3.09108 22.0402 3.05402C21.948 3.01696 21.8493 2.99859 21.7499 3H20.7499H12.7499V2.25C12.7514 2.14962 12.7327 2.04997 12.6949 1.95695C12.6571 1.86394 12.601 1.77946 12.53 1.70852C12.4589 1.63757 12.3744 1.58161 12.2813 1.54395C12.1883 1.50629 12.0886 1.48769 11.9882 1.48926ZM3.99994 4.5H11.8769C11.9574 4.51323 12.0395 4.51323 12.1201 4.5H19.9999V15.25C19.9999 15.9491 19.449 16.5 18.7499 16.5H14.6093C14.5767 16.4946 14.5437 16.4913 14.5107 16.4902C14.4656 16.4894 14.4205 16.4927 14.3759 16.5H9.62494C9.57234 16.4914 9.51898 16.4885 9.46576 16.4912C9.43926 16.4927 9.41285 16.4957 9.38666 16.5H5.24994C4.55083 16.5 3.99994 15.9491 3.99994 15.25V4.5ZM17.2353 6.99316C17.0405 6.99884 16.8556 7.08009 16.7197 7.21973L11.7499 12.1895L9.78021 10.2197C9.63955 10.0791 9.44882 10.0001 9.24994 10.0001C9.05106 10.0001 8.86032 10.0791 8.71967 10.2197L6.21967 12.7197C6.14769 12.7888 6.09022 12.8716 6.05063 12.9632C6.01105 13.0548 5.99013 13.1534 5.98912 13.2532C5.98811 13.3529 6.00701 13.4519 6.04473 13.5443C6.08244 13.6367 6.13821 13.7206 6.20877 13.7912C6.27933 13.8617 6.36326 13.9175 6.45564 13.9552C6.54802 13.9929 6.647 14.0118 6.74678 14.0108C6.84656 14.0098 6.94514 13.9889 7.03673 13.9493C7.12833 13.9097 7.2111 13.8523 7.28021 13.7803L9.24994 11.8105L11.2197 13.7803C11.3603 13.9209 11.5511 13.9999 11.7499 13.9999C11.9488 13.9999 12.1396 13.9209 12.2802 13.7803L17.7802 8.28027C17.8884 8.1749 17.9623 8.03931 17.9921 7.89125C18.022 7.7432 18.0065 7.58958 17.9476 7.4505C17.8887 7.31141 17.7892 7.19335 17.6621 7.11175C17.535 7.03015 17.3863 6.98882 17.2353 6.99316Z" fill="currentColor"/>
							</svg>
						</span>
						<?php echo esc_html($titlu_grafic); ?>
					</button>
				</li>
			<?php endif; ?>
			<?php if( !empty( $titlu_tabel ) ) : ?>
				<li class="nav-item" role="presentation">
					<button class="nav-link d-inline-flex align-items-center justify-content-center fw-bold" id="table-tab" data-bs-toggle="tab" data-bs-target="#table-tab-pane" type="button" role="tab" aria-controls="table-tab-pane" aria-selected="false">
						<span class="icon">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M7.23843 4.48925C7.20209 4.4902 7.16586 4.49379 7.13004 4.5H3.75015C2.5164 4.5 1.50015 5.51625 1.50015 6.75V9.62695C1.48693 9.70747 1.48693 9.7896 1.50015 9.87011V14.1269C1.48693 14.2075 1.48693 14.2896 1.50015 14.3701V17.25C1.50015 18.4837 2.5164 19.5 3.75015 19.5H7.12711C7.20762 19.5132 7.28976 19.5132 7.37027 19.5H11.8771C11.9576 19.5132 12.0398 19.5132 12.1203 19.5H16.6271C16.7076 19.5132 16.7898 19.5132 16.8703 19.5H20.2502C21.4839 19.5 22.5002 18.4837 22.5002 17.25V14.373C22.5134 14.2925 22.5134 14.2104 22.5002 14.1299V9.87304C22.5134 9.79253 22.5134 9.71039 22.5002 9.62988V6.75C22.5002 5.51625 21.4839 4.5 20.2502 4.5H16.8732C16.7927 4.48677 16.7106 4.48677 16.63 4.5H12.1232C12.0427 4.48677 11.9606 4.48677 11.88 4.5H7.3732C7.32869 4.49237 7.28359 4.48877 7.23843 4.48925ZM3.75015 6H6.50015V9H3.00015V6.75C3.00015 6.32675 3.3269 6 3.75015 6ZM8.00015 6H11.2502V9H8.00015V6ZM12.7502 6H16.0002V9H12.7502V6ZM17.5002 6H20.2502C20.6734 6 21.0002 6.32675 21.0002 6.75V9H17.5002V6ZM3.00015 10.5H6.50015V13.5H3.00015V10.5ZM8.00015 10.5H11.2502V13.5H8.00015V10.5ZM12.7502 10.5H16.0002V13.5H12.7502V10.5ZM17.5002 10.5H21.0002V13.5H17.5002V10.5ZM3.00015 15H6.50015V18H3.75015C3.3269 18 3.00015 17.6732 3.00015 17.25V15ZM8.00015 15H11.2502V18H8.00015V15ZM12.7502 15H16.0002V18H12.7502V15ZM17.5002 15H21.0002V17.25C21.0002 17.6732 20.6734 18 20.2502 18H17.5002V15Z" fill="currentColor"/>
							</svg>
						</span>
						<?php echo esc_html($titlu_tabel); ?>
					</button>
				</li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>

	<div class="tab-content">
		<!-- Chart tab -->
		<div class="tab-pane fade show active" id="chart-tab-pane" role="tabpanel" aria-labelledby="chart-tab" tabindex="0">
			<div class="intro">
				<h2 class="fw-bold"><?php echo esc_html( $titlu_grafic ); ?></h2>
				<p><?php echo wp_kses_post( $subtitlu_grafic ); ?></p>
			</div>
			<div class="row">
				<div class="col-lg-4 pe-lg-0">
					<div class="activities-grid d-flex flex-wrap mb-3 mb-md-4" id="activitiesGrid">
						<!-- JavaScript will generate cards -->
					</div>
				</div>
				<div class="col-lg-8">
					<div class="chart-wrapper">
						<canvas id="economicChart"></canvas>
					</div>
				</div>
			</div>

			<?php if( !empty( $descriere_grafic ) ) : ?>
				<div class="chart-description bg-info rounded-5 mb-3 mb-md-4">
					<?php echo wp_kses_post( $descriere_grafic ); ?>
				</div>
			<?php endif; ?>

			<?php if( !empty( $sursa_datelor ) ) : ?>
				<div class="chart-description text-center border fs-5 rounded-5 mb-3 mb-md-5">
					<?php echo wp_kses_post($sursa_datelor); ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- Table tab -->
		<div class="tab-pane fade" id="table-tab-pane" role="tabpanel" aria-labelledby="table-tab" tabindex="0">
			<div class="intro mb-0">
				<h2 class="fw-bold"><?php echo esc_html( $titlu_tabel ); ?></h2>
				<p><?php echo wp_kses_post( $subtitlu_tabel ); ?></p>
			</div>

			<!-- Data Table -->
			<div id="activityDataTable"></div>

			<?php if( !empty( $descriere_tabel ) ) : ?>
				<div class="chart-description bg-info rounded-5 mb-3 mb-md-4">
					<?php echo wp_kses_post( $descriere_tabel ); ?>
				</div>
			<?php endif; ?>

			<?php if( !empty( $sursa_datelor ) ) : ?>
				<div class="chart-description text-center border fs-5 rounded-5 mb-3 mb-md-5">
					<?php echo wp_kses_post($sursa_datelor); ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php
get_footer();
