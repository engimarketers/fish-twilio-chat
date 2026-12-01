<?php
require_once __DIR__ . '/../vendor/autoload.php'; // Or the path to autoload.php if installed manually
require_once __DIR__ . '/../config.php';

use Twilio\Rest\Client;

class TwilioHandler {
    private $client;

    public function __construct() {
        $this->client = new Client(TWILIO_SID, TWILIO_AUTH_TOKEN);
    }

    // Method to send a message
    public function sendMessage($to, $message) {
        $messageInstance = $this->client->messages->create(
            $to,
            [
                'from' => TWILIO_NUMBER,
                'body' => $message
            ]
        );
        return $messageInstance;
    }

    // Method to fetch message history
    public function getMessages($number) {
        // Implement fetching messages from the database where from_number or to_number equals $number
    }
}
?>