<?php
// Twilio credentials
define('TWILIO_SID', getenv('TWILIO_SID'));
define('TWILIO_AUTH_TOKEN', getenv('TWILIO_AUTH_TOKEN'));
define('TWILIO_NUMBER', getenv('TWILIO_NUMBER'));

// Database credentials
define('DB_HOST', getenv('DB_HOST'));
define('DB_USER', getenv('DB_USER'));
define('DB_PASS', getenv('DB_PASS'));
define('DB_NAME', getenv('DB_NAME'));
define('BASE_URL', getenv('BASE_URL') ?: '/');

// API Key for webhook authentication
define('API_KEY', getenv('API_KEY'));

?>
