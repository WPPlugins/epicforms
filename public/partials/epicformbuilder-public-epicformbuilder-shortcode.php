<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode mount point; the public bundle renders the form into it.
 *
 * @var string $id - The ID of the form to be displayed.
 */
?>
<div class="wp-block-group epicforms" data-id="<?php echo esc_attr( $id ); ?>"></div>
