<?php
/**
 * The Popup block: registration, editor text, front-end markup and the list of pages that use it.
 *
 * @package BrightDeskPopupBlock
 */

namespace BrightDesk\PopupBlock;

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script( 'bdpb-editor', url( 'block/editor.js' ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data' ), VERSION, true );
		wp_register_script(
			'bdpb-view',
			url( 'block/view.js' ),
			array(),
			VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( 'bdpb-style', url( 'block/style.css' ), array(), VERSION );
		wp_register_style( 'bdpb-editor-style', url( 'block/editor.css' ), array(), VERSION );
		register_block_type( dirname( FILE ) . '/block' );
	}
);

add_action(
	'enqueue_block_editor_assets',
	static function () {
		wp_add_inline_script( 'bdpb-editor', 'window.bdpbEditor = ' . wp_json_encode( editor_config() ) . ';', 'before' );
	}
);

/**
 * Text and samples for the editor. All visible words come from here so they use the site's language.
 */
function editor_config(): array {
	return array(
		'title'   => __( 'Popup', 'brightdesk-popup-block' ),
		'strings' => array(
			'ask'          => __( 'What do you want to show?', 'brightdesk-popup-block' ),
			'askHelp'      => __( 'Pick one to get a sample dialog. You can change every word and block afterwards.', 'brightdesk-popup-block' ),
			'offer'        => __( 'An offer', 'brightdesk-popup-block' ),
			'notice'       => __( 'A notice', 'brightdesk-popup-block' ),
			'signup'       => __( 'A signup link', 'brightdesk-popup-block' ),
			'empty'        => __( 'Start empty', 'brightdesk-popup-block' ),
			'dialog'       => __( 'Dialog content', 'brightdesk-popup-block' ),
			'opensFrom'    => __( 'Opens from the button above. Visitors close it with Escape, the close button or a click outside.', 'brightdesk-popup-block' ),
			'preview'      => __( 'Preview', 'brightdesk-popup-block' ),
			'previewHelp'  => __( 'Press Escape or the close button. Focus goes back to the Preview button, as it does on the page.', 'brightdesk-popup-block' ),
			'phone'        => __( 'Phone width', 'brightdesk-popup-block' ),
			'close'        => __( 'Close', 'brightdesk-popup-block' ),
			'settings'     => __( 'Popup', 'brightdesk-popup-block' ),
			'buttonText'   => __( 'Button text', 'brightdesk-popup-block' ),
			'buttonPh'     => __( 'Add button text', 'brightdesk-popup-block' ),
			'label'        => __( 'Dialog name', 'brightdesk-popup-block' ),
			'labelHelp'    => __( 'Screen readers announce this name when the dialog opens.', 'brightdesk-popup-block' ),
			'size'         => __( 'Width', 'brightdesk-popup-block' ),
			'small'        => __( 'Small', 'brightdesk-popup-block' ),
			'medium'       => __( 'Medium', 'brightdesk-popup-block' ),
			'large'        => __( 'Large', 'brightdesk-popup-block' ),
			'linkName'     => __( 'Link name', 'brightdesk-popup-block' ),
			/* translators: %s: example link such as #offer. */
			'linkHelp'     => __( 'Any link on this page that points to %s also opens this dialog, and so does that address in the browser.', 'brightdesk-popup-block' ),
			'duplicate'    => __( 'Another popup on this page uses this link name. Change one of them.', 'brightdesk-popup-block' ),
			'emptyContent' => __( 'Add blocks to the dialog: a heading, text, an image, buttons.', 'brightdesk-popup-block' ),
		),
		'samples' => array(
			'offer'  => array(
				'button'  => __( 'See the offer', 'brightdesk-popup-block' ),
				'label'   => __( 'Offer', 'brightdesk-popup-block' ),
				'id'      => 'offer',
				'heading' => __( '20% off your first order', 'brightdesk-popup-block' ),
				'text'    => __( 'Use the code WELCOME20 at checkout. The code works until the end of this month.', 'brightdesk-popup-block' ),
				'cta'     => __( 'Shop now', 'brightdesk-popup-block' ),
				'url'     => home_url( '/' ),
			),
			'notice' => array(
				'button'  => __( 'Opening hours', 'brightdesk-popup-block' ),
				'label'   => __( 'Opening hours', 'brightdesk-popup-block' ),
				'id'      => 'hours',
				'heading' => __( 'Holiday opening hours', 'brightdesk-popup-block' ),
				'text'    => __( 'We are closed from 24 to 26 December. Orders placed in that time ship on 27 December.', 'brightdesk-popup-block' ),
				'cta'     => '',
				'url'     => '',
			),
			'signup' => array(
				'button'  => __( 'Get the newsletter', 'brightdesk-popup-block' ),
				'label'   => __( 'Newsletter', 'brightdesk-popup-block' ),
				'id'      => 'newsletter',
				'heading' => __( 'One email a month', 'brightdesk-popup-block' ),
				'text'    => __( 'New articles and nothing else. You can leave with one click in any email.', 'brightdesk-popup-block' ),
				'cta'     => __( 'Sign up', 'brightdesk-popup-block' ),
				'url'     => home_url( '/newsletter/' ),
			),
		),
	);
}

/**
 * Front-end markup: an open button and a native dialog holding the inner blocks.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Rendered inner blocks.
 */
function popup_markup( array $attributes, string $content ): string {
	$id = sanitize_title( (string) ( $attributes['popupId'] ?? '' ) );
	if ( '' === $id ) {
		$id = 'popup';
	}

	$size   = in_array( $attributes['size'] ?? '', array( 'small', 'medium', 'large' ), true ) ? $attributes['size'] : 'medium';
	$button = trim( (string) ( $attributes['buttonText'] ?? '' ) );
	$label  = trim( (string) ( $attributes['label'] ?? '' ) );
	if ( '' === $label ) {
		$label = '' !== $button ? wp_strip_all_tags( $button ) : __( 'Dialog', 'brightdesk-popup-block' );
	}

	$html  = '<div ' . get_block_wrapper_attributes( array( 'class' => 'bdpb' ) ) . '>';
	if ( '' !== $button ) {
		$html .= '<button type="button" class="wp-element-button bdpb__open" aria-haspopup="dialog" aria-controls="' . esc_attr( $id ) . '">' . wp_kses_post( $button ) . '</button>';
	}
	$html .= '<dialog id="' . esc_attr( $id ) . '" tabindex="-1" class="bdpb__dialog bdpb__dialog--' . esc_attr( $size ) . '" aria-label="' . esc_attr( $label ) . '">';
	$html .= '<form method="dialog" class="bdpb__bar"><button type="submit" class="bdpb__close" aria-label="' . esc_attr__( 'Close', 'brightdesk-popup-block' ) . '"><span aria-hidden="true">&times;</span></button></form>';
	$html .= '<div class="bdpb__body">' . $content . '</div>';
	$html .= '</dialog></div>';
	return $html;
}

/**
 * Keep the list of published pages that hold a popup (shown on the Popups screen, and counted for the review link).
 *
 * @param int      $post_id Post ID.
 * @param \WP_Post $post    Post object.
 */
function track_post( int $post_id, \WP_Post $post ): void {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$posts = get_option( 'bdpb_posts', array() );
	$posts = is_array( $posts ) ? array_map( 'intval', $posts ) : array();
	$has   = 'publish' === $post->post_status && has_block( 'brightdesk/popup', $post );
	if ( $has && ! in_array( $post_id, $posts, true ) ) {
		$posts[] = $post_id;
		// Each page counts once towards the review link, also when it goes back to draft and is published again.
		$counted = get_option( 'bdpb_counted', $posts );
		$counted = is_array( $counted ) ? array_map( 'intval', $counted ) : array();
		if ( false === get_option( 'bdpb_counted' ) || ! in_array( $post_id, $counted, true ) ) {
			$counted[] = $post_id;
			$counted   = array_values( array_unique( $counted ) );
			update_option( 'bdpb_counted', $counted, false );
			update_option( 'bdpb_published', count( $counted ), false );
		}
	} elseif ( ! $has ) {
		$posts = array_values( array_diff( $posts, array( $post_id ) ) );
	}
	update_option( 'bdpb_posts', $posts, false );
}
add_action( 'save_post', __NAMESPACE__ . '\\track_post', 10, 2 );
