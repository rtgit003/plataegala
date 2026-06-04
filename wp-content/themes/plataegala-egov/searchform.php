<?php
/**
 * Custom search form template.
 *
 * Label is visually hidden (visually-hidden) but remains accessible
 * to screen readers and search engines. Submit button stays as in
 * the original design.
 *
 * @package PlataEgala
 */

$unique_id = wp_unique_id( 'search-form-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $unique_id ); ?>" class="visually-hidden">
		<?php echo esc_html_x( 'Caută:', 'label', 'plataegala' ); ?>
	</label>
	<input
		type="search"
		id="<?php echo esc_attr( $unique_id ); ?>"
		class="search-field"
		placeholder="<?php echo esc_attr_x( 'Căutare…', 'placeholder', 'plataegala' ); ?>"
		value="<?php echo get_search_query(); ?>"
		name="s"
	/>
	<input
		type="submit"
		class="search-submit"
		value="<?php echo esc_attr_x( 'Căutare', 'submit button', 'plataegala' ); ?>"
	/>
</form>
