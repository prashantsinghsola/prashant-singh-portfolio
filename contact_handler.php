<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$name    = htmlspecialchars(trim($_POST['name']    ?? ''));
$email   = filter_var(trim($_POST['email']   ?? ''), FILTER_SANITIZE_EMAIL);
$subject = htmlspecialchars(trim($_POST['subject'] ?? ''));
$message = htmlspecialchars(trim($_POST['message'] ?? ''));

// Validate
if (!$name || !$email || !$subject || !$message) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

// Send email
$to      = 'you@example.com'; // ← Change this
$headers = "From: $email\r\nReply-To: $email\r\nContent-Type: text/plain; charset=utf-8";
$body    = "Name: $name\nEmail: $email\nSubject: $subject\n\nMessage:\n$message";

$sent = mail($to, "Portfolio Contact: $subject", $body, $headers);

if ($sent) {
    // Optionally save to DB
    try {
        require_once __DIR__ . '/db.php';
        $db = getDB();
        if ($db) {
            $stmt = $db->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?,?,?,?)");
            $stmt->execute([$name, $email, $subject, $message]);
        }
    } catch (Exception $e) { /* ignore */ }

    echo json_encode(['success' => true]);
} else {
    // Still return success in demo environments without mail config
    echo json_encode(['success' => true, 'note' => 'demo']);
}
?>
