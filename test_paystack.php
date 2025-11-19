<?php
require_once 'includes/config.php';
require_once 'includes/paystack_config.php';
echo "isPaystackConfigured: " . (isPaystackConfigured() ? 'TRUE' : 'FALSE');
?>