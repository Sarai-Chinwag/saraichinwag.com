<?php
/**
 * Mediavine Journey ad blocklist for Spawn template pages and the upscale page.
 *
 * Mediavine reads the blocklist div only from the content area, so it is printed
 * on the theme's sarai_chinwag_before_page_content hook.
 *
 * @see https://journeymv.zendesk.com/hc/en-us/articles/25515886400539
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sarai_site_should_block_ads() {
	if ( ! is_page() ) {
		return false;
	}

	$template = get_page_template_slug();
	if ( 'spawn-app' === $template || 'template-spawn.php' === $template ) {
		return true;
	}

	$blocked_slugs = array( 'upscale' );
	$current_slug  = get_post_field( 'post_name', get_queried_object_id() );

	return in_array( $current_slug, $blocked_slugs, true );
}

add_action(
	'sarai_chinwag_before_page_content',
	function () {
		if ( sarai_site_should_block_ads() ) {
			echo '<div id="ad-management-config-settings" data-blocklist-all="1"></div>';
		}
	}
);
