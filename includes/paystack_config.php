<?php
// paystack_config.php

// Paystack Configuration
define('PAYSTACK_SECRET_KEY', 'sk_test_3879b2a690d3eafe84398bbb16f913334498b609');
define('PAYSTACK_PUBLIC_KEY', 'pk_test_ab66fc4389f795c4d97e17c04e42f2beaf15c883');
define('PAYSTACK_BASE_URL', 'https://api.paystack.co');
define('PAYSTACK_INITIALIZE_URL', PAYSTACK_BASE_URL . '/transaction/initialize');
define('PAYSTACK_VERIFY_URL', PAYSTACK_BASE_URL . '/transaction/verify/');

// Bursary payment amount
define('BURSARY_AMOUNT', 5000); // Fixed amount in Naira

/**
 * Initialize Paystack payment
 */
function initializePaystackPayment($email, $amount, $reference, $callback_url) {
    $url = PAYSTACK_INITIALIZE_URL;
    
    $fields = [
        'email' => $email,
        'amount' => $amount * 100, // Convert to kobo
        'reference' => $reference,
        'callback_url' => $callback_url,
        'metadata' => json_encode([
            'custom_fields' => [
                [
                    'display_name' => "Bursary Payment",
                    'variable_name' => "bursary_payment",
                    'value' => "Online Bursary System"
                ]
            ]
        ])
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
        "Content-Type: application/x-www-form-urlencoded",
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return json_decode($result, true);
}

/**
 * Verify Paystack payment
 */
function verifyPaystackPayment($reference) {
    $url = PAYSTACK_VERIFY_URL . $reference;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . PAYSTACK_SECRET_KEY
    ]);
    
    $result = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($result, true);
}

/**
 * Check if Paystack is configured
 */
function isPaystackConfigured() {
    return !empty(PAYSTACK_SECRET_KEY) && PAYSTACK_SECRET_KEY !== 'sk_test_xxxxxxxxxxxxx';
}
?>