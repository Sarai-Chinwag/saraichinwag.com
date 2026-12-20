<?php
/**
 * "Upscale Your Images" CTAs: a sidebar widget and an inline link after gallery badges.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$file = 'assets/upload-cta.css';
		wp_enqueue_style(
			'sarai-site-upload-cta',
			SARAI_SITE_URL . $file,
			array(),
			(string) filemtime( SARAI_SITE_PATH . $file )
		);
	}
);

add_action(
	'sarai_chinwag_after_sidebar_widgets',
	function () {
		?>
		<section class="widget widget-cta widget-cta--primary">
			<h2 class="widget-title"><?php esc_html_e( 'Upscale Your Images', 'sarai-site' ); ?></h2>
			<p class="widget-cta__description"><?php esc_html_e( 'Upscale any image to print-quality using AI.', 'sarai-site' ); ?></p>
			<a href="<?php echo esc_url( home_url( '/upscale/' ) ); ?>" class="widget-cta__button"><?php esc_html_e( 'Upload an Image →', 'sarai-site' ); ?></a>
		</section>
		<?php
	}
);

add_action(
	'sarai_chinwag_after_gallery_badges',
	function () {
		?>
		<p class="upload-cta-inline">
			<?php esc_html_e( 'Have your own image?', 'sarai-site' ); ?>
			<a href="<?php echo esc_url( home_url( '/upscale/' ) ); ?>"><?php esc_html_e( 'Upscale it →', 'sarai-site' ); ?></a>
		</p>
		<?php
	}
);
