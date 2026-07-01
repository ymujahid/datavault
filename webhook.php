<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    $event = \Stripe\Webhook::constructEvent($payload, $signature, STRIPE_WEBHOOK_SECRET);
} catch (Throwable $exception) {
    http_response_code(400);
    exit('Invalid webhook.');
}

if ($event->type === 'checkout.session.completed') {
    $session = $event->data->object;
    $plan = find_plan((string) $session->metadata->plan_id);
    if ($plan) {
        $stmt = db()->prepare("DELETE FROM subscriptions WHERE user_id = ? AND city = ?");
        $stmt->execute([(int) $session->metadata->user_id, $plan['city']]);

        $stmt = db()->prepare(
            "INSERT INTO subscriptions (user_id, plan_id, city, data_types, price_cents, start_month, status, stripe_subscription_id)
             VALUES (?, ?, ?, ?, ?, DATE_FORMAT(CURRENT_DATE, '%Y-%m'), 'active', ?)"
        );
        $stmt->execute([
            (int) $session->metadata->user_id,
            $plan['id'],
            $plan['city'],
            plan_type_string($plan['types']),
            $plan['price_cents'],
            (string) $session->subscription,
        ]);
    }
}

http_response_code(200);
