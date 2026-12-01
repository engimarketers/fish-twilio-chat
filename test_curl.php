<?php
// Initialize curl
$ch = curl_init("https://www.google.com");

// Set options
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10); // timeout in seconds

// Execute request
$response = curl_exec($ch);

// Check for errors
if ($response === false) {
    echo "cURL Error: " . curl_error($ch);
} else {
    echo "Success! Response length: " . strlen($response);
}

// Always close the handle
curl_close($ch);
?>
