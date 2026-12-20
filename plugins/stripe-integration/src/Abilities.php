<?php
declare(strict_types=1);

namespace StripeIntegration;

/**
 * WordPress Abilities API integration for AI agents.
 */
class Abilities
{
    public function register(): void
    {
        // Only register if abilities API is available.
        if (!function_exists('wp_register_ability')) {
            return;
        }

        // Register abilities on the correct hook.
        add_action('wp_abilities_api_init', [$this, 'register_abilities']);
        add_action('wp_abilities_api_categories_init', [$this, 'register_categories']);
    }

    /**
     * Register ability category.
     */
    public function register_categories(): void
    {
        if (!function_exists('wp_register_ability_category')) {
            return;
        }

        wp_register_ability_category('stripe', [
            'title'       => __('Stripe', 'stripe-integration'),
            'description' => __('Stripe payment integration abilities.', 'stripe-integration'),
        ]);
    }

    /**
     * Register abilities with the WordPress Abilities API.
     */
    public function register_abilities(): void
    {
        wp_register_ability('stripe_get_config', [
            'title'       => __('Get Stripe Configuration', 'stripe-integration'),
            'description' => __('Returns current Stripe configuration status (without revealing secrets).', 'stripe-integration'),
            'callback'    => [$this, 'get_config'],
            'category'    => 'stripe',
        ]);

        wp_register_ability('stripe_test_connection', [
            'title'       => __('Test Stripe Connection', 'stripe-integration'),
            'description' => __('Tests the current Stripe API connection.', 'stripe-integration'),
            'callback'    => [$this, 'test_connection'],
            'category'    => 'stripe',
        ]);

        wp_register_ability('stripe_get_webhook_url', [
            'title'       => __('Get Stripe Webhook URL', 'stripe-integration'),
            'description' => __('Returns the webhook URL to configure in Stripe dashboard.', 'stripe-integration'),
            'callback'    => [$this, 'get_webhook_url'],
            'category'    => 'stripe',
        ]);
    }

    /**
     * Get Stripe configuration status.
     *
     * @return array Configuration status.
     */
    public function get_config(): array
    {
        $settings = Settings::get_settings();

        return [
            'test_mode'          => !empty($settings['test_mode']),
            'test_keys_set'      => !empty($settings['test_secret_key']) && !empty($settings['test_publishable_key']),
            'live_keys_set'      => !empty($settings['live_secret_key']) && !empty($settings['live_publishable_key']),
            'webhook_secret_set' => !empty($settings['webhook_secret']),
            'configured'         => stripe_integration_is_configured(),
        ];
    }

    /**
     * Test Stripe API connection.
     *
     * @return array Connection test result.
     */
    public function test_connection(): array
    {
        $result = StripeClient::validate_configuration();

        if ($result === true) {
            return [
                'success' => true,
                'message' => __('Connection successful.', 'stripe-integration'),
            ];
        }

        return [
            'success' => false,
            'message' => $result instanceof \WP_Error
                ? $result->get_error_message()
                : __('Unable to connect to Stripe.', 'stripe-integration'),
        ];
    }

    /**
     * Get webhook URL for Stripe dashboard.
     *
     * @return array Webhook URL.
     */
    public function get_webhook_url(): array
    {
        return [
            'webhook_url' => stripe_integration_get_webhook_url(),
            'note'        => __('Add this URL in your Stripe Dashboard under Developers > Webhooks.', 'stripe-integration'),
        ];
    }
}
