<?php
require_once '../includes/db_connect.php';
require_once '../classes/TwilioHandler.php';

// Ensure the session is started if you are using sessions
// session_start();

$number = $_GET['number'] ?? '';

if (empty($number)) {
    die("No number specified.");
}

// Fetch messages involving this number
$stmt = $conn->prepare("SELECT * FROM messages WHERE from_number = ? OR to_number = ? ORDER BY date_sent ASC");

// Assign $number to separate variables to avoid pass-by-reference errors
$from_number = $number;
$to_number = $number;

$stmt->bind_param("ss", $from_number, $to_number);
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

    // Assign values to variables for bind_param
    $from_number = TWILIO_NUMBER;
    $to_number = $number;
    $message_body = $messageBody;
    $message_sid = $messageInstance->sid;

    // Insert the outgoing message into the database
    $stmt = $conn->prepare("INSERT INTO messages (from_number, to_number, message_body, direction, message_sid) VALUES (?, ?, ?, 'outbound', ?)");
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
        <?php foreach ($messages as $message): ?>
            <div class="message <?php echo $message['direction']; ?>">
                <p><?php echo nl2br(htmlspecialchars($message['message_body'])); ?></p>
                <span class="timestamp"><?php echo htmlspecialchars($message['date_sent']); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <form method="post" action="">
        <div class="mb-3">
            <textarea name="message_body" class="form-control" rows="3" placeholder="Type your message..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Send</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>