<?php
include 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin'])) {
    header('Location: login.php');
    exit;
}

// Verify this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validate and sanitize inputs
$slot_id = filter_input(INPUT_POST, 'slot_id', FILTER_VALIDATE_INT);
$vehicle_number = trim(filter_input(INPUT_POST, 'vehicle_number', FILTER_SANITIZE_STRING));
$start_time = filter_input(INPUT_POST, 'start_time', FILTER_SANITIZE_STRING);
$end_time = filter_input(INPUT_POST, 'end_time', FILTER_SANITIZE_STRING);

// Validate inputs
if (!$slot_id || empty($vehicle_number) || empty($start_time) || empty($end_time)) {
    $_SESSION['error'] = "Please fill all required fields properly";
    header('Location: reserve.php?slot_id='.$slot_id);
    exit;
}

// Check time validity
$current_time = time();
$start_timestamp = strtotime($start_time);
$end_timestamp = strtotime($end_time);

if ($start_timestamp < $current_time || $end_timestamp <= $start_timestamp) {
    $_SESSION['error'] = "Invalid time selection";
    header('Location: reserve.php?slot_id='.$slot_id);
    exit;
}

// Check slot availability
$stmt = $conn->prepare("SELECT id, status FROM parking_slots WHERE id = ? AND status = 'available'");
$stmt->bind_param("i", $slot_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "The selected slot is no longer available";
    header('Location: index.php');
    exit;
}

// Process reservation
try {
    $conn->begin_transaction();

    // 1. Create reservation
    $stmt = $conn->prepare("INSERT INTO reservations (user_id, slot_id, vehicle_number, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $_SESSION['user_id'], $slot_id, $vehicle_number, $start_time, $end_time);
    $stmt->execute();
    $reservation_id = $conn->insert_id;

    // 2. Update slot status
    $stmt = $conn->prepare("UPDATE parking_slots SET status = 'reserved', vehicle_number = ? WHERE id = ?");
    $stmt->bind_param("si", $vehicle_number, $slot_id);
    $stmt->execute();

    // 3. Log the activity
    $stmt = $conn->prepare("INSERT INTO parking_logs (slot_id, user_id, old_status, new_status, vehicle_number) VALUES (?, ?, 'available', 'reserved', ?)");
    $stmt->bind_param("iis", $slot_id, $_SESSION['user_id'], $vehicle_number);
    $stmt->execute();

    $conn->commit();

    $_SESSION['success'] = "Reservation #$reservation_id confirmed for $vehicle_number";
    header('Location: index.php');
    exit;

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Reservation failed: " . $e->getMessage();
    header('Location: reserve.php?slot_id='.$slot_id);
    exit;
}