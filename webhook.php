<?php
require_once 'includes/db_connect.php';
require_once 'vendor/autoload.php'; // Or 'classes/TwilioSDK/autoload.php' if installed manually

// Use the Twilio helper library
use Twilio\Twiml;

// Retrieve the incoming message data
$from = $_POST['From'];
$to = $_POST['To'];
$body = $_POST['Body'];
$messageSid = $_POST['MessageSid'];

// Insert the incoming message into the database
$stmt = $conn->prepare("INSERT INTO messages (from_number, to_number, message_body, direction, message_sid) VALUES (?, ?, ?, 'inbound', ?)");
$stmt->bind_param("ssss", $from, $to, $body, $messageSid);
$stmt->execute();
$stmt->close();

// Send an empty response to Twilio
$response = new Twiml();
header("Content-Type: text/xml");
echo $response;
?>