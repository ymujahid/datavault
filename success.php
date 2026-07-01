<?php
require_once __DIR__ . '/config.php';
$user = require_user();

require_once __DIR__ . '/vendor/autoload.php';
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

$sessionId = $_GET['session_id'] ?? '';
if ($sessionId) {
    $session = \Stripe\Checkout\Session::retrieve($sessionId);
    if ($session && $session->payment_status === 'paid' && (int) $session->metadata->user_id === (int) $user['id']) {
        activate_subscription((int) $user['id'], (string) $session->metadata->plan_id, (string) $session->subscription);
        set_flash('Subscription activated.');
    }
}

header('Location: plans.php');

function activate_subscription(int $userId, string $planId, string $stripeSubscriptionId): void
{
    $plan = find_plan($planId);
    if (!$plan) {
        return;
    }

    $stmt = db()->prepare("DELETE FROM subscriptions WHERE user_id = ? AND city = ?");
    $stmt->execute([$userId, $plan['city']]);

    $stmt = db()->prepare(
        "INSERT INTO subscriptions (user_id, plan_id, city, data_types, price_cents, start_month, status, stripe_subscription_id)
         VALUES (?, ?, ?, ?, ?, DATE_FORMAT(CURRENT_DATE, '%Y-%m'), 'active', ?)"
    );
    $stmt->execute([$userId, $plan['id'], $plan['city'], plan_type_string($plan['types']), $plan['price_cents'], $stripeSubscriptionId]);
}
