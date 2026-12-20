<?php
declare(strict_types=1);

namespace StripeIntegration;

use WP_Error;

class Settings
{
    public const OPTION_NAME = 'stripe_integration_settings';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_post_stripe_integration_test_connection', [$this, 'handle_test_connection']);
    }

    public static function get_settings(): array
    {
        $defaults = [
            'test_mode' => true,
            'test_secret_key' => '',
            'test_publishable_key' => '',
            'live_secret_key' => '',
            'live_publishable_key' => '',
            'webhook_secret' => '',
        ];

        $settings = get_option(self::OPTION_NAME, []);
        if (!is_array($settings)) {
            $settings = [];
        }

        return array_merge($defaults, $settings);
    }

    public function register_menu(): void
    {
        add_options_page(
            __('Stripe Integration', 'stripe-integration'),
            __('Stripe Integration', 'stripe-integration'),
            'manage_options',
            'stripe-integration',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings(): void
    {
        register_setting(
            'stripe_integration_settings_group',
            self::OPTION_NAME,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default' => self::get_settings(),
            ]
        );

        add_settings_section(
            'stripe_integration_main',
            __('Stripe Settings', 'stripe-integration'),
            '__return_false',
            'stripe-integration'
        );

        add_settings_field(
            'test_mode',
            __('Test Mode', 'stripe-integration'),
            [$this, 'render_test_mode'],
            'stripe-integration',
            'stripe_integration_main'
        );

        add_settings_field(
            'test_secret_key',
            __('Test Secret Key', 'stripe-integration'),
            [$this, 'render_text_field'],
            'stripe-integration',
            'stripe_integration_main',
            [
                'key' => 'test_secret_key',
                'type' => 'password',
                'description' => __('Starts with sk_test_', 'stripe-integration'),
            ]
        );

        add_settings_field(
            'test_publishable_key',
            __('Test Publishable Key', 'stripe-integration'),
            [$this, 'render_text_field'],
            'stripe-integration',
            'stripe_integration_main',
            [
                'key' => 'test_publishable_key',
                'type' => 'text',
                'description' => __('Starts with pk_test_', 'stripe-integration'),
            ]
        );

        add_settings_field(
            'live_secret_key',
            __('Live Secret Key', 'stripe-integration'),
            [$this, 'render_text_field'],
            'stripe-integration',
            'stripe_integration_main',
            [
                'key' => 'live_secret_key',
                'type' => 'password',
                'description' => __('Starts with sk_live_', 'stripe-integration'),
            ]
        );

        add_settings_field(
            'live_publishable_key',
            __('Live Publishable Key', 'stripe-integration'),
            [$this, 'render_text_field'],
            'stripe-integration',
            'stripe_integration_main',
            [
                'key' => 'live_publishable_key',
                'type' => 'text',
                'description' => __('Starts with pk_live_', 'stripe-integration'),
            ]
        );

        add_settings_field(
            'webhook_secret',
            __('Webhook Secret', 'stripe-integration'),
            [$this, 'render_text_field'],
            'stripe-integration',
            'stripe_integration_main',
            [
                'key' => 'webhook_secret',
                'type' => 'password',
                'description' => __('Starts with whsec_', 'stripe-integration'),
            ]
        );
    }

    public function sanitize_settings($input): array
    {
        $settings = self::get_settings();
        if (!is_array($input)) {
            $input = [];
        }
        $settings['test_mode'] = !empty($input['test_mode']);

        $keys = [
            'test_secret_key',
            'test_publishable_key',
            'live_secret_key',
            'live_publishable_key',
            'webhook_secret',
        ];

        foreach ($keys as $key) {
            $value = isset($input[$key]) ? (string) $input[$key] : '';
            $settings[$key] = sanitize_text_field($value);
        }

        return $settings;
    }

    public function render_settings_page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = self::get_settings();
        $test_url = add_query_arg(
            [
                'action' => 'stripe_integration_test_connection',
            ],
            admin_url('admin-post.php')
        );
        $webhook_url = stripe_integration_get_webhook_url();

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Stripe Integration', 'stripe-integration') . '</h1>';

        if (isset($_GET['stripe_integration_test'])) {
            $status = sanitize_text_field(wp_unslash($_GET['stripe_integration_test']));
            if ($status === 'success') {
                echo '<div class="notice notice-success"><p>' . esc_html__('Connection successful.', 'stripe-integration') . '</p></div>';
            } elseif ($status === 'error') {
                $message = isset($_GET['stripe_integration_message'])
                    ? sanitize_text_field(wp_unslash($_GET['stripe_integration_message']))
                    : __('Unable to connect to Stripe.', 'stripe-integration');
                echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
            }
        }

        echo '<form method="post" action="options.php">';
        settings_fields('stripe_integration_settings_group');
        do_settings_sections('stripe-integration');
        submit_button();
        echo '</form>';

        echo '<hr />';
        echo '<h2>' . esc_html__('Webhook', 'stripe-integration') . '</h2>';
        echo '<p>' . esc_html__('Use this URL in your Stripe dashboard:', 'stripe-integration') . '</p>';
        echo '<p><code>' . esc_html($webhook_url) . '</code></p>';

        echo '<form method="post" action="' . esc_url($test_url) . '">';
        wp_nonce_field('stripe_integration_test_connection');
        submit_button(__('Test Connection', 'stripe-integration'), 'secondary');
        echo '</form>';
        echo '</div>';
    }

    public function render_test_mode(): void
    {
        $settings = self::get_settings();
        $checked = !empty($settings['test_mode']);

        echo '<label>';
        echo '<input type="checkbox" name="' . esc_attr(self::OPTION_NAME) . '[test_mode]" value="1" ' . checked($checked, true, false) . ' />';
        echo ' ' . esc_html__('Enable test mode', 'stripe-integration');
        echo '</label>';
    }

    public function render_text_field(array $args): void
    {
        $settings = self::get_settings();
        $key = isset($args['key']) ? (string) $args['key'] : '';
        $type = isset($args['type']) ? (string) $args['type'] : 'text';
        $description = isset($args['description']) ? (string) $args['description'] : '';

        $value = $key !== '' && isset($settings[$key]) ? (string) $settings[$key] : '';

        echo '<input type="' . esc_attr($type) . '" class="regular-text" name="' . esc_attr(self::OPTION_NAME) . '[' . esc_attr($key) . ']" value="' . esc_attr($value) . '" />';
        if ($description !== '') {
            echo '<p class="description">' . esc_html($description) . '</p>';
        }
    }

    public function handle_test_connection(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'stripe-integration'));
        }

        check_admin_referer('stripe_integration_test_connection');

        $result = StripeClient::validate_configuration();
        $args = [
            'page' => 'stripe-integration',
        ];

        if ($result === true) {
            $args['stripe_integration_test'] = 'success';
        } else {
            $args['stripe_integration_test'] = 'error';
            if ($result instanceof WP_Error) {
                $args['stripe_integration_message'] = $result->get_error_message();
            }
        }

        wp_safe_redirect(add_query_arg($args, admin_url('options-general.php')));
        exit;
    }
}
