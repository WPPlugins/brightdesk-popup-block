<?php
/**
 * Popup block output.
 *
 * @package BrightDeskPopupBlock
 */

defined( 'ABSPATH' ) || exit;

echo BrightDesk\PopupBlock\popup_markup( (array) $attributes, (string) $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside popup_markup(); inner blocks are already rendered block HTML.
