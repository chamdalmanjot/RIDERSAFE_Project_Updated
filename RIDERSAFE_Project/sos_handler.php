<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';

// Ensure only logged-in riders can trigger this
if (!isset($_SESSION['user_id'])) { exit(); }

$user_id = (int)$_SESSION['user_id'];
$msg = "🚨 EMERGENCY: Manual SOS triggered by rider!";

// 1. Record SOS in database
$stmt = $conn->prepare("INSERT INTO pings (rider_id, status, message) VALUES (?, 'emergency', ?)");
$stmt->bind_param("is", $user_id, $msg);
$stmt->execute();

// 2. Push notification to trusted contacts
$notif = $conn->prepare("INSERT INTO notifications (user_id, type, message) 
                         SELECT contact_id, 'emergency', ? 
                         FROM contact_links WHERE rider_id = ? AND status = 'accepted'");
$notif->bind_param("si", $msg, $user_id);
$notif->execute();

echo json_encode(['status' => 'success']);