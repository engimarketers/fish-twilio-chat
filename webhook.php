<?php
// Include database connection and Twilio SDK
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/vendor/autoload.php';

use Twilio\TwiML\MessagingResponse;

try {
    // Retrieve the incoming message data
    $from = $_POST['From'] ?? '';
    $to = $_POST['To'] ?? '';
    $body = $_POST['Body'] ?? '';
    $messageSid = $_POST['MessageSid'] ?? '';

    // Validate required fields
    if (empty($from) || empty($to) || empty($body) || empty($messageSid)) {
        throw new Exception("Missing required POST parameters.");
    }

    // Trim and sanitize phone numbers
    $from = trim($from);
    $to = trim($to);
    $from = str_replace(' ', '', $from);
    $to = str_replace(' ', '', $to);

    // Ensure that phone numbers include '+'
    if (strpos($from, '+') !== 0) {
        $from = '+' . ltrim($from, '0');
    }
    if (strpos($to, '+') !== 0) {
        $to = '+' . ltrim($to, '0');
    }

    // Insert the incoming message into the database
    $stmt = $conn->prepare("
        INSERT INTO messages (from_number, to_number, message_body, direction, message_sid) 
        VALUES (?, ?, ?, 'inbound', ?)
    ");
    $stmt->bind_param("ssss", $from, $to, $body, $messageSid);
    $stmt->execute();
    $stmt->close();

    // Send an empty TwiML response to Twilio
    $response = new MessagingResponse();
    header("Content-Type: text/xml");
    //echo $response;

    // Send a webhook to Airtable
    $airtableWebhookUrl = getenv('AIRTABLE_WEBHOOK_URL');

    // Prepare data for the webhook
    $webhookData = [
        'phone' => $from,
        'body' => $body,
    ];

    // Initialize cURL
    $ch = curl_init($airtableWebhookUrl);

    // Configure cURL options
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($webhookData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Content-Type: application/json',
    ]);

    // Execute the request
    $result = curl_exec($ch);

    // Check for cURL errors
    if ($result === false) {
        $curlError = curl_error($ch);
        error_log("cURL Error in webhook.php: " . $curlError);
    } else {
        // Optionally, check the response from Airtable
        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($httpStatus !== 200) {
            error_log("Airtable webhook response status: " . $httpStatus . ". Response: " . $result);
        }
    }

    // Close cURL resource
    curl_close($ch);

} catch (Exception $e) {
    // Log the error
    error_log("Error in webhook.php: " . $e->getMessage());

    // Optionally, send an error response to Twilio
    $response = new MessagingResponse();
    $response->message("An error occurred processing your message.");
    header("Content-Type: text/xml");
    echo $response;

    // Set HTTP response code to 500
    http_response_code(500);
}
?>
