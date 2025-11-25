<?php
session_start();
include 'includes/config.php';

// Security checks
if (!isset($_SESSION['loggedin'])) {
    die('<div class="alert alert-danger">Unauthorized access</div>');
}

$status = $_GET['status'] ?? '';
$valid_statuses = ['available', 'occupied', 'reserved', 'maintenance'];

if (!in_array($status, $valid_statuses)) {
    die('<div class="alert alert-danger">Invalid status requested</div>');
}

// Get slots with this status
$stmt = $conn->prepare("SELECT * FROM parking_slots WHERE status = ? ORDER BY slot_number");
$stmt->bind_param("s", $status);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0): ?>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Slot</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Vehicle</th>
                    <th>Updated</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['slot_number']) ?></td>
                    <td><?= ucfirst($row['slot_type']) ?></td>
                    <td><?= htmlspecialchars($row['location']) ?></td>
                    <td><?= $row['vehicle_number'] ? htmlspecialchars($row['vehicle_number']) : 'None' ?></td>
                    <td><?= date('M j, g:i A', strtotime($row['last_updated'])) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <div class="text-end">
        <small class="text-muted">Showing <?= $result->num_rows ?> slots</small>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        No parking slots found with status: <?= ucfirst($status) ?>
    </div>
<?php endif; ?>