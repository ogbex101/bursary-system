<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['type']) && $_POST['type'] == 'verification' && isset($_POST['code_id'])) {
        if (is_admin_user()) {
            mark_verification_notification_shown(intval($_POST['code_id']));
        }
    } elseif (isset($_POST['type']) && $_POST['type'] == 'code_request' && isset($_POST['request_id'])) {
        if (is_super_admin()) {
            mark_code_request_notification_shown(intval($_POST['request_id']));
        }
    }
}