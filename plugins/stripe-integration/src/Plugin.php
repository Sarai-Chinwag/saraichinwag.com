<?php
declare(strict_types=1);

namespace StripeIntegration;

class Plugin
{
    public function register(): void
    {
        $settings = new Settings();
        $settings->register();

        $webhook = new WebhookHandler();
        $webhook->register();

        $abilities = new Abilities();
        $abilities->register();
    }
}
