<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helper function to format error response
 */
function vetspire_format_error_response($error, $status_code = 500) {
    $error_code = is_wp_error($error) ? $error->get_error_code() : 'unknown_error';
    $error_message = is_wp_error($error) ? $error->get_error_message() : (is_string($error) ? $error : 'Unknown error');
    $error_data = is_wp_error($error) ? $error->get_error_data() : null;

    return new WP_REST_Response([
        'error' => $error_message,
        'code'  => $error_code,
        'details' => $error_data,
    ], $status_code);
}

/**
 * Helper function to validate date format
 */
function vetspire_validate_date($date) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * Helper function to check if date is in the past
 */
function vetspire_is_date_in_past($date) {
    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    $today = new DateTime('today');
    return $date_obj < $today;
}

/**
 * Helper function to check if date is too soon (for production safety)
 */
function vetspire_is_date_too_soon($date, $min_days_ahead = 1) {
    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    $min_date = new DateTime('today');
    $min_date->modify("+{$min_days_ahead} days");
    return $date_obj < $min_date;
}

/**
 * Helper function to validate email
 */
function vetspire_validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Helper function to validate and normalize phone number
 * Removes all non-digit characters and validates the result
 * @param string $phone Phone number to validate
 * @return string|false Normalized phone number (digits only) or false if invalid
 */
function vetspire_validate_and_normalize_phone($phone) {
    if (empty($phone) || !is_string($phone)) {
        return false;
    }
    
    // Remove all non-digit characters
    $normalized = preg_replace('/\D/', '', $phone);
    
    // Check if we have at least some digits (minimum 10 digits for most phone numbers)
    if (empty($normalized) || strlen($normalized) < 10) {
        return false;
    }
    
    return $normalized;
}

