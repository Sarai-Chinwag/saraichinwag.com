<?php
/**
 * Plugin Name: Sarai Site
 * Description: saraichinwag.com site behavior: Mediavine ad blocklist, upscale CTAs and Data Machine title patterns.
 * Version: 1.0.0
 * Author: Sarai Chinwag
 * Requires PHP: 7.4
 * Text Domain: sarai-site
 *
 * Replaces the sarai-ad-blocker, sarai-upload-cta and sarai-datamachine-filters mu-plugins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SARAI_SITE_VERSION', '1.0.0' );
define( 'SARAI_SITE_PATH', plugin_dir_path( __FILE__ ) );
define( 'SARAI_SITE_URL', plugin_dir_url( __FILE__ ) );

require_once SARAI_SITE_PATH . 'inc/ad-blocker.php';
require_once SARAI_SITE_PATH . 'inc/upload-cta.php';
require_once SARAI_SITE_PATH . 'inc/datamachine-filters.php';
