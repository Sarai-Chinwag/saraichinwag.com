<?php
declare(strict_types=1);

namespace StripeIntegration;

use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

class WebhookHandler
{
    private const RATE_LIMIT_KEY = 'stripe_integration_webhook_rate';
    private const RATE_LIMIT_PREFIX = 'stripe_integration_webhook_rate_ip_';
    private const RATE_LIMIT_WINDOW = 60;
    private const RATE_LIMIT_MAX = 60;

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void
    {
        register_rest_route('stripe-integration/v1', '/webhook', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_webhook'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function handle_webhook(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        if (!$this->allow_request()) {
            return new WP_Error('stripe_integration_rate_limited', __('Too many webhook requests.', 'stripe-integration'), ['status' => 429]);
        }

        $settings = Settings::get_settings();
        $secret = isset($settings['webhook_secret']) ? (string) $settings['webhook_secret'] : '';
        if ($secret === '') {
            return new WP_Error('stripe_integration_missing_webhook_secret', __('Webhook secret is not configured.', 'stripe-integration'), ['status' => 400]);
        }

        $payload = $request->get_body();
        $signature = (string) $request->get_header('stripe-signature');

        if ($signature === '') {
            return new WP_Error('stripe_integration_missing_signature', __('Missing Stripe signature header.', 'stripe-integration'), ['status' => 400]);
        }

        try {
            $event = Webhook::constructEvent($payload, $signature, $secret);
        } catch (SignatureVerificationException $exception) {
            return new WP_Error('stripe_integration_invalid_signature', $exception->getMessage(), ['status' => 400]);
        } catch (\UnexpectedValueException $exception) {
            return new WP_Error('stripe_integration_invalid_payload', $exception->getMessage(), ['status' => 400]);
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_webhook_error', $exception->getMessage(), ['status' => 500]);
        }

        $event_data = isset($event->data->object) ? $event->data->object : null;
        $event_type = isset($event->type) ? (string) $event->type : '';

        if ($event_type !== '') {
            do_action('stripe_integration_webhook_' . $event_type, $event_data, $event);
            $action = 'stripe_integration_webhook_' . str_replace('.', '_', $event_type);
            do_action($action, $event_data, $event);
        }

        do_action('stripe_integration_webhook', $event);

        $response = [
            'received' => true,
        ];

        $response = apply_filters('stripe_integration_webhook_response', $response, $event);

        return new WP_REST_Response($response, 200);
    }

    private function allow_request(): bool
    {
        $key = self::RATE_LIMIT_KEY;
        $ip = $this->get_request_ip();
        if ($ip !== '') {
            $key = self::RATE_LIMIT_PREFIX . md5($ip);
        }

        $count = (int) get_transient($key);
        $count++;
        set_transient($key, $count, self::RATE_LIMIT_WINDOW);

        return $count <= self::RATE_LIMIT_MAX;
    }

    private function get_request_ip(): string
    {
        $ip = '';

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim((string) $parts[0]);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = (string) $_SERVER['REMOTE_ADDR'];
        }

        return sanitize_text_field($ip);
    }
}
