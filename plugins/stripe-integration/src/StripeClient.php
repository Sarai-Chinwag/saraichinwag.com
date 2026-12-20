<?php
declare(strict_types=1);

namespace StripeIntegration;

use Stripe\BillingPortal\Session as BillingPortalSession;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\Customer;
use Stripe\Invoice;
use Stripe\Refund;
use Stripe\Stripe;
use Stripe\StripeClient as StripeSdk;
use Stripe\Subscription;
use Stripe\StripeObject;
use WP_Error;

class StripeClient
{
    public static function get_api_key(bool $publishable = false): string
    {
        $settings = Settings::get_settings();
        $test_mode = !empty($settings['test_mode']);

        if ($publishable) {
            return $test_mode ? (string) $settings['test_publishable_key'] : (string) $settings['live_publishable_key'];
        }

        return $test_mode ? (string) $settings['test_secret_key'] : (string) $settings['live_secret_key'];
    }

    public static function init(): bool
    {
        $secret_key = self::get_api_key(false);
        if ($secret_key === '') {
            return false;
        }

        Stripe::setApiKey($secret_key);
        return true;
    }

    public static function create_checkout_session(array $params): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        $context = $params['context'] ?? null;
        if (array_key_exists('context', $params)) {
            unset($params['context']);
        }
        $params = apply_filters('stripe_integration_checkout_params', $params, $context);

        try {
            $session = CheckoutSession::create($params);
            if ($session instanceof StripeObject) {
                $data = $session->toArray();
                do_action('stripe_integration_checkout_created', $data, $params);
                return $data;
            }
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_checkout_error', $exception->getMessage());
        }

        return new WP_Error('stripe_integration_checkout_error', __('Unable to create checkout session.', 'stripe-integration'));
    }

    public static function create_billing_portal_session(string $customer_id, string $return_url): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $session = BillingPortalSession::create([
                'customer' => $customer_id,
                'return_url' => $return_url,
            ]);

            return $session instanceof StripeObject ? $session->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_billing_portal_error', $exception->getMessage());
        }
    }

    public static function create_refund(string $payment_intent_id, ?int $amount = null, string $reason = ''): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        $payload = [
            'payment_intent' => $payment_intent_id,
        ];

        if ($amount !== null) {
            $payload['amount'] = $amount;
        }

        if ($reason !== '') {
            $payload['reason'] = $reason;
        }

        try {
            $refund = Refund::create($payload);
            return $refund instanceof StripeObject ? $refund->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_refund_error', $exception->getMessage());
        }
    }

    public static function cancel_subscription(string $subscription_id, bool $immediately = false): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            if ($immediately) {
                $subscription = Subscription::cancel($subscription_id, []);
            } else {
                $subscription = Subscription::update($subscription_id, [
                    'cancel_at_period_end' => true,
                ]);
            }

            return $subscription instanceof StripeObject ? $subscription->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_subscription_cancel_error', $exception->getMessage());
        }
    }

    public static function update_subscription(string $subscription_id, array $params): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $subscription = Subscription::update($subscription_id, $params);
            return $subscription instanceof StripeObject ? $subscription->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_subscription_update_error', $exception->getMessage());
        }
    }

    public static function get_invoices(string $customer_id, int $limit = 10): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        $limit = max(1, min(100, $limit));

        try {
            $invoices = Invoice::all([
                'customer' => $customer_id,
                'limit' => $limit,
            ]);

            if ($invoices instanceof StripeObject) {
                return $invoices->toArray();
            }
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_invoice_error', $exception->getMessage());
        }

        return new WP_Error('stripe_integration_invoice_error', __('Unable to retrieve invoices.', 'stripe-integration'));
    }

    public static function create_customer(array $params): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $customer = Customer::create($params);
            return $customer instanceof StripeObject ? $customer->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_customer_error', $exception->getMessage());
        }
    }

    public static function retrieve_checkout_session(string $session_id): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $session = CheckoutSession::retrieve($session_id);
            return $session instanceof StripeObject ? $session->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_checkout_retrieve_error', $exception->getMessage());
        }
    }

    public static function validate_configuration(): bool|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $client = new StripeSdk(self::get_api_key(false));
            $client->balance->retrieve();
            return true;
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_connection_failed', $exception->getMessage());
        }
    }

    /**
     * Retrieve a customer.
     *
     * @param string $customer_id Stripe customer ID.
     * @return array|WP_Error Customer data or error.
     */
    public static function retrieve_customer(string $customer_id): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $customer = Customer::retrieve($customer_id);
            return $customer instanceof StripeObject ? $customer->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_customer_error', $exception->getMessage());
        }
    }

    /**
     * Create a payment intent (for off-session charges like auto-refill).
     *
     * @param array $params Payment intent parameters.
     * @return array|WP_Error Payment intent data or error.
     */
    public static function create_payment_intent(array $params): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $intent = \Stripe\PaymentIntent::create($params);
            return $intent instanceof StripeObject ? $intent->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_payment_intent_error', $exception->getMessage());
        }
    }

    /**
     * Retrieve a subscription.
     *
     * @param string $subscription_id Stripe subscription ID.
     * @return array|WP_Error Subscription data or error.
     */
    public static function retrieve_subscription(string $subscription_id): array|WP_Error
    {
        if (!self::init()) {
            return new WP_Error('stripe_integration_missing_key', __('Stripe API key is not configured.', 'stripe-integration'));
        }

        try {
            $subscription = Subscription::retrieve($subscription_id);
            return $subscription instanceof StripeObject ? $subscription->toArray() : [];
        } catch (\Throwable $exception) {
            return new WP_Error('stripe_integration_subscription_error', $exception->getMessage());
        }
    }
}
