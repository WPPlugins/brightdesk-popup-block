<?php
/**
 * Plugin Name: BrightDesk Popup Block
 * Description: A block that opens a popup dialog from a button or a link on the same page. Build the dialog from normal blocks. Native dialog element: Escape closes it, focus returns to the button, video stops on close.
 * Version: 1.0.1
 * Requires at least: 6.7
 * Requires PHP: 8.0
 * Author: BrightDesk
 * Author URI: https://brightdeskapps.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: brightdesk-popup-block
 *
 * @package BrightDeskPopupBlock
 */

namespace BrightDesk\PopupBlock;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.0.1';
const SLUG    = 'brightdesk-popup-block';
const FILE    = __FILE__;

require_once __DIR__ . '/includes/block.php';
require_once __DIR__ . '/includes/admin.php';

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . SLUG ) ) . '">' . esc_html__( 'Popups', 'brightdesk-popup-block' ) . '</a>' );
		return $links;
	}
);

/**
 * Plugin URL for an asset.
 *
 * @param string $path Path inside the plugin folder.
 */
function url( string $path ): string {
	return plugins_url( $path, __FILE__ );
}
