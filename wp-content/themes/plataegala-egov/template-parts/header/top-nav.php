<?php
$info_minister = get_field('info_minister', 'option');
$gov_logo = ASSETS_PATH.'img/egov-logo.svg';
?>
<div class="site-header__top-nav bg-body-secondary">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-9">
				<?php if( !empty($info_minister) ) {
					echo plataegala_generate_top_logo( $info_minister );
				} else { ?>
					<img src="<?php echo esc_url( $gov_logo ); ?>" alt="Guvernul Republicii Moldova" class="site-header__gov-logo img-fluid">
				<?php } ?>
			</div>

			<!-- lang switcher -->
			<div class="col-3 text-end">
				<?php if ( defined( 'ICL_SITEPRESS_VERSION' ) ) :
					// Display the WPML language switcher
					do_action( 'wpml_add_language_selector' );
				endif; ?>
			</div>
			<!-- /.lang switcher -->
		</div>
	</div>
</div>
