<?php
/**
 * Removes this plugin's options. Popups already placed in posts stay in the post content.
 *
 * @package BrightDeskPopupBlock
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'bdpb_posts', 'bdpb_published', 'bdpb_counted' ) as $bdpb_option ) {
	delete_option( $bdpb_option );
}
