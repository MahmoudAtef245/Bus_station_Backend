<?php
/**
 * Twilio API Configuration for WhatsApp Notifications
 */

// Your Twilio Account SID and Auth Token from twilio.com/console
define('TWILIO_ACCOUNT_SID', 'ACe8c066955fef545d032d867c6a2fe074');
define('TWILIO_AUTH_TOKEN', 'f6f380f8e8e9a7dfaafa924e41fe2dad');

// The Twilio WhatsApp number (e.g., 'whatsapp:+14155238886' for sandbox)
define('TWILIO_WHATSAPP_FROM', 'whatsapp:+14155238886');

// Set to true to enable Sandbox mode or for testing purposes
define('TWILIO_TEST_MODE', true);

// Twilio Content API Template SID
define('TWILIO_CONTENT_SID', 'HXb5b62575e6e4ff6129ad7c8efe1f983e');

/**
 * Helper to format phone numbers for Twilio (WhatsApp)
 * Assumes 11-digit Egyptian numbers (e.g., 01012345678)
 * Converts to E.164 format (e.g., +201012345678)
 */
function formatWhatsAppNumber($number) {
    $clean = preg_replace('/\D/', '', $number);
    // If it starts with 0, remove it and add +20
    if (strpos($clean, '0') === 0) {
        $clean = substr($clean, 1);
    }
    // Prepend +20 if not already there
    if (strpos($clean, '20') !== 0) {
        $clean = '20' . $clean;
    }
    return 'whatsapp:+' . $clean;
}
