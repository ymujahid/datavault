<?php
require_once __DIR__ . '/config.php';
$user = require_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: plans.php');
    exit;
}

$plan = find_plan($_POST['plan_id'] ?? '');
if (!$plan) {
    set_flash('Unknown plan.', 'error');
    header('Location: plans.php');
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

$session = \Stripe\Checkout\Session::create([
    'mode' => 'subscription',
    'customer_email' => $user['email'],
    'line_items' => [[
        'quantity' => 1,
        'price_data' => [
            'currency' => 'usd',
            'unit_amount' => $plan['price_cents'],
            'recurring' => ['interval' => 'month'],
            'product_data' => ['name' => APP_NAME . ' - ' . $plan['name']],
        ],
    ]],
    'metadata' => [
        'user_id' => (string) $user['id'],
        'plan_id' => $plan['id'],
    ],
    'subscription_data' => [
        'metadata' => [
            'user_id' => (string) $user['id'],
            'plan_id' => $plan['id'],
        ],
    ],
    'success_url' => BASE_URL . '/success.php?session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => BASE_URL . '/plans.php',
]);

header('Location: ' . $session->url, true, 303);
