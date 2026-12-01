<?php
// send_message_webhook.php

require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/classes/TwilioHandler.php';
require_once __DIR__ . '/config.php';

// Set response headers
header('Content-Type: application/json');

try {
    // Check for the API key
    if (API_KEY === false || API_KEY === '' || !isset($_GET['api_key']) || $_GET['api_key'] !== API_KEY) {
        throw new Exception('Invalid API key.', 401);
    }

    // Ensure the request method is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. POST required.', 405);
    }

    // Get the raw POST data
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);

    // Check if JSON decoding was successful
    if ($data === null) {
        throw new Exception('Invalid JSON input.', 400);
    }

    // Validate and sanitize input data
    $number = isset($data['number']) ? trim($data['number']) : '';
    $messageBody = isset($data['message']) ? trim($data['message']) : '';

    if (empty($number) || empty($messageBody)) {
        throw new Exception('Both "number" and "message" fields are required.', 400);
    }

    // Sanitize phone number
    $number = str_replace([' ', '-', '(', ')'], '', $number);
    if (strpos($number, '+') !== 0) {
        $number = '+' . ltrim($number, '0');
    }

    // Send the message using TwilioHandler
    $twilio = new TwilioHandler();
    $messageInstance = $twilio->sendMessage($number, $messageBody);

    // Prepare data for database insertion
    $from_number = TWILIO_NUMBER; // Ensure TWILIO_NUMBER includes '+'
    $to_number = $number;         // Recipient's number with '+'
    $message_sid = $messageInstance->sid;

    // Insert the outgoing message into the database
    $stmt = $conn->prepare("
        INSERT INTO messages (from_number, to_number, message_body, direction, message_sid) 
        VALUES (?, ?, ?, 'outbound', ?)
    ");
    if (!$stmt) {
        throw new Exception('Database prepare failed: ' . $conn->error, 500);
    }
    $stmt->bind_param("ssss", $from_number, $to_number, $messageBody, $message_sid);
    if (!$stmt->execute()) {
        throw new Exception('Database execute failed: ' . $stmt->error, 500);
    }
    $stmt->close();

    // Return a success response
    echo json_encode([
        'status' => 'success',
        'message' => 'SMS sent successfully.',
        'data' => [
            'to' => $to_number,
            'message_body' => $messageBody,
            'message_sid' => $message_sid,
        ],
    ]);
} catch (Exception $e) {
    // Set the appropriate HTTP response code
    $code = $e->getCode() ? $e->getCode() : 500;
    http_response_code($code);

    // Log the error
    error_log('Error in send_message_webhook.php: ' . $e->getMessage());

    // Return an error response
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);
}
?>
