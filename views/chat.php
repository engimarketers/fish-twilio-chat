<?php
require_once '../includes/db_connect.php';
require_once '../classes/TwilioHandler.php';

// Get the number from the URL parameter
$number = $_GET['number'] ?? '';

if (empty($number)) {
    die("No number specified.");
}

// Trim whitespace and replace spaces (in case '+' was converted to space)
$number = trim($number);
$number = str_replace(' ', '', $number);

// If the number starts with '00', replace it with '+'
if (strpos($number, '00') === 0) {
    $number = '+' . substr($number, 2);
}

// Ensure the phone number includes '+'
if (strpos($number, '+') !== 0) {
    $number = '+' . $number;
}

// Normalize the number by removing '+'
$normalized_number = str_replace('+', '', $number);

// Fetch messages involving this number, normalizing phone numbers for comparison
$stmt = $conn->prepare("
    SELECT * FROM messages 
    WHERE REPLACE(from_number, '+', '') = ? 
       OR REPLACE(to_number, '+', '') = ? 
    ORDER BY date_sent ASC
");

// Bind the parameters
$stmt->bind_param("ss", $normalized_number, $normalized_number);

// Execute the query
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}
$stmt->close();

// Handle sending a new message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageBody = $_POST['message_body'];

    // Create an instance of TwilioHandler
    $twilio = new TwilioHandler();

    // Send the message via Twilio
    $messageInstance = $twilio->sendMessage($number, $messageBody);

    // Prepare data for insertion
    $from_number = TWILIO_NUMBER;  // Ensure TWILIO_NUMBER includes '+'
    $to_number = $number;          // $number now includes '+'

    $message_body = $messageBody;
    $message_sid = $messageInstance->sid;

    // Insert the outgoing message into the database
    $stmt = $conn->prepare("
        INSERT INTO messages (from_number, to_number, message_body, direction, message_sid) 
        VALUES (?, ?, ?, 'outbound', ?)
    ");
    $stmt->bind_param("ssss", $from_number, $to_number, $message_body, $message_sid);
    $stmt->execute();
    $stmt->close();

    // Refresh the page to display the new message
    header("Location: chat.php?number=" . urlencode($number));
    exit();
}
?>
<?php include '../includes/header.php'; ?>

<div class="container">
    <h2>Chat with <?php echo htmlspecialchars($number); ?></h2>
    <div class="chat-window">
        <?php if (!empty($messages)): ?>
            <?php foreach ($messages as $message): ?>
                <div class="message <?php echo $message['direction']; ?>">
                    <p><?php echo nl2br(htmlspecialchars($message['message_body'])); ?></p>
                    <span class="timestamp"><?php echo htmlspecialchars($message['date_sent']); ?></span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No messages found for this number.</p>
        <?php endif; ?>
    </div>
    <form method="post" action="">
        <div class="mb-3">
            <textarea name="message_body" class="form-control" rows="3" placeholder="Type your message..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Send</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
