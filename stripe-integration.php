<?php
declare(strict_types=1);
/**
 * Plugin Name: Stripe Integration
 * Description: Generic Stripe payment integration for WordPress plugins
 * Version: 1.0.0
 * Requires at least: 6.9
 * Requires PHP: 8.1
 * Text Domain: stripe-integration
 */

if (!defined('ABSPATH')) {
    exit;
}

// Hard requirement: WordPress 6.9+
if (version_compare(get_bloginfo('version'), '6.9', '<')) {
    add_action('admin_notices', static function (): void {
        echo '<div class="notice notice-error"><p>';
        echo esc_html__('Stripe Integration requires WordPress 6.9 or higher.', 'stripe-integration');
        echo '</p></div>';
    });
    return;
}

define('STRIPE_INTEGRATION_VERSION', '1.0.0');
define('STRIPE_INTEGRATION_PATH', plugin_dir_path(__FILE__));
define('STRIPE_INTEGRATION_URL', plugin_dir_url(__FILE__));
define('STRIPE_INTEGRATION_BASENAME', plugin_basename(__FILE__));

$autoload = STRIPE_INTEGRATION_PATH . 'vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

add_action('plugins_loaded', static function (): void {
    if (!class_exists('StripeIntegration\\Plugin')) {
        return;
    }

    $plugin = new StripeIntegration\Plugin();
    $plugin->register();
});

// Load text domain.
add_action('init', static function (): void {
    load_plugin_textdomain('stripe-integration', false, dirname(STRIPE_INTEGRATION_BASENAME) . '/languages');
}, 5);

/**
 * Check if Stripe is configured.
 */
function stripe_integration_is_configured(): bool
{
    if (!class_exists('StripeIntegration\\Settings')) {
        return false;
    }

    $settings = StripeIntegration\Settings::get_settings();
    $test_mode = !empty($settings['test_mode']);

    if ($test_mode) {
        return !empty($settings['test_secret_key']) && !empty($settings['test_publishable_key']);
    }

    return !empty($settings['live_secret_key']) && !empty($settings['live_publishable_key']);
}

/**
 * Get publishable key for frontend.
 */
function stripe_integration_get_publishable_key(): string
{
    if (!class_exists('StripeIntegration\\StripeClient')) {
        return '';
    }

    return StripeIntegration\StripeClient::get_api_key(true);
}

/**
 * Check if in test mode.
 */
function stripe_integration_is_test_mode(): bool
{
    if (!class_exists('StripeIntegration\\Settings')) {
        return true;
    }

    $settings = StripeIntegration\Settings::get_settings();
    return !empty($settings['test_mode']);
}

/**
 * Get webhook URL.
 */
function stripe_integration_get_webhook_url(): string
{
    return site_url('/wp-json/stripe-integration/v1/webhook');
}
