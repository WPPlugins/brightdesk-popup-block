<?php
/**
 * Settings > Popups: how to add a popup and the list of published pages that hold one.
 *
 * @package BrightDeskPopupBlock
 */

namespace BrightDesk\PopupBlock;

defined( 'ABSPATH' ) || exit;

const MORE_URL = 'https://brightdeskapps.com/';

add_action(
	'admin_menu',
	static function () {
		add_options_page(
			__( 'Popups', 'brightdesk-popup-block' ),
			__( 'Popups', 'brightdesk-popup-block' ),
			'edit_posts',
			SLUG,
			__NAMESPACE__ . '\\render_page'
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( false === strpos( (string) $hook, SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'bdpb-admin', url( 'assets/admin.css' ), array(), VERSION );
		wp_enqueue_script_module( 'bdpb-review-ask', url( 'review-ask/review-ask.js' ), array(), VERSION );
	}
);

/**
 * Link names used by the popups on one post.
 *
 * @param \WP_Post $post Post.
 * @return string[]
 */
function popup_ids( \WP_Post $post ): array {
	$ids   = array();
	$stack = parse_blocks( $post->post_content );
	while ( $stack ) {
		$block = array_shift( $stack );
		if ( 'brightdesk/popup' === ( $block['blockName'] ?? '' ) ) {
			$ids[] = '#' . ( sanitize_title( (string) ( $block['attrs']['popupId'] ?? '' ) ) ? sanitize_title( (string) $block['attrs']['popupId'] ) : 'popup' );
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$stack = array_merge( $stack, $block['innerBlocks'] );
		}
	}
	return $ids;
}

/**
 * The Popups screen.
 */
function render_page(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$ids   = get_option( 'bdpb_posts', array() );
	$ids   = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	$posts = $ids ? get_posts(
		array(
			'post__in'       => $ids,
			'post_type'      => 'any',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'modified',
		)
	) : array();
	// A password-protected page shows its link names only to people who may edit it.
	$posts = array_filter(
		$posts,
		static function ( $post ) {
			return '' === $post->post_password || current_user_can( 'edit_post', $post->ID );
		}
	);
	?>
	<div class="wrap bdpb-admin">
		<h1><?php esc_html_e( 'Popups', 'brightdesk-popup-block' ); ?></h1>
		<p class="bdpb-lead"><?php esc_html_e( 'Add a button that opens a dialog. You build the dialog from normal blocks, so it looks like the rest of your site.', 'brightdesk-popup-block' ); ?></p>
		<ol class="bdpb-steps">
			<li><?php esc_html_e( 'In the editor, add the Popup block where the button should go.', 'brightdesk-popup-block' ); ?></li>
			<li><?php esc_html_e( 'Pick an offer, a notice or a signup link. A sample dialog appears. Change the words and blocks.', 'brightdesk-popup-block' ); ?></li>
			<li><?php esc_html_e( 'Press Preview to try it. Escape closes it. Then publish the page.', 'brightdesk-popup-block' ); ?></li>
		</ol>
		<p>
			<?php if ( current_user_can( 'edit_pages' ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Add a popup to a new page', 'brightdesk-popup-block' ); ?></a>
			<?php endif; ?>
		</p>

		<h2><?php esc_html_e( 'Published pages with a popup', 'brightdesk-popup-block' ); ?></h2>
		<?php if ( ! $posts ) : ?>
			<p><?php esc_html_e( 'None yet. Pages show here after you publish them with a Popup block.', 'brightdesk-popup-block' ); ?></p>
		<?php else : ?>
			<table class="widefat striped bdpb-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Page', 'brightdesk-popup-block' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Links that open a popup', 'brightdesk-popup-block' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Updated', 'brightdesk-popup-block' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $posts as $post ) : ?>
					<tr>
						<td>
							<strong><?php echo esc_html( get_the_title( $post ) ? get_the_title( $post ) : __( '(no title)', 'brightdesk-popup-block' ) ); ?></strong>
							<div class="row-actions">
								<?php if ( current_user_can( 'edit_post', $post->ID ) ) : ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Edit', 'brightdesk-popup-block' ); ?></a> |
								<?php endif; ?>
								<a href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>"><?php esc_html_e( 'View', 'brightdesk-popup-block' ); ?></a>
							</div>
						</td>
						<td><code><?php echo esc_html( implode( '  ', popup_ids( $post ) ) ); ?></code></td>
						<td><?php echo esc_html( get_the_modified_date( '', $post ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<p class="bdpb-more">
			<?php esc_html_e( 'Opening after a delay or a scroll depth, and showing a popup once per visit, are planned for a separate BrightDesk Pro add-on.', 'brightdesk-popup-block' ); ?>
			<a href="<?php echo esc_url( MORE_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'More from BrightDesk', 'brightdesk-popup-block' ); ?></a>
		</p>
		<div data-bd-funnel-app="wp-popupblock" data-bd-locale="<?php echo esc_attr( determine_locale() ); ?>" data-bd-user="<?php echo esc_attr( (string) get_current_user_id() ); ?>" data-bd-rating="https://wordpress.org/support/plugin/brightdesk-popup-block/reviews/#new-post" data-bd-success="<?php echo esc_attr( (string) (int) get_option( 'bdpb_published', 0 ) ); ?>"></div>
	</div>
	<?php
}
