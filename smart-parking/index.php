<?php
session_start();
include 'includes/config.php';

// Redirect if not logged in
if (!isset($_SESSION['loggedin'])) {
    header('Location: login.php');
    exit;
}

// Status color mapping
$statusColors = [
    'available' => '#4CAF50',
    'occupied' => '#F44336',
    'reserved' => '#FFC107',
    'maintenance' => '#9E9E9E'
];

// Get parking statistics
$stats = [];
$statuses = array_keys($statusColors);
foreach ($statuses as $status) {
    $sql = "SELECT COUNT(*) as count FROM parking_slots WHERE status = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats[$status] = $result->fetch_assoc()['count'];
}

// Include header
include 'includes/header.php';
?>

<div class="modern-dashboard">
    <div class="dashboard-header">
        <h1><i class="fas fa-parking"></i> Parking Overview</h1>
        <p class="last-updated">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
    </div>

    <!-- Interactive Stats Grid -->
    <div class="stats-grid">
        <?php foreach ($statuses as $status): ?>
        <button class="stat-card clickable-stat" 
                style="--card-color: <?php echo $statusColors[$status]; ?>"
                data-status="<?php echo $status; ?>">
            <div class="stat-icon">
                <i class="fas fa-<?php 
                    echo $status === 'available' ? 'check-circle' : 
                         ($status === 'occupied' ? 'car' : 
                         ($status === 'reserved' ? 'clock' : 'tools')); 
                ?>"></i>
            </div>
            <div class="stat-info">
                <span class="stat-number"><?php echo $stats[$status]; ?></span>
                <span class="stat-title"><?php echo ucfirst($status); ?></span>
            </div>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Status Details Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusModalTitle">Parking Slots</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="statusModalBody">
                    <div class="text-center py-4">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p>Loading data...</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Parking Slots Table -->
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="mb-0"><i class="fas fa-car"></i> All Parking Slots</h3>
            <a href="add_slot.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add New Slot
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Slot Number</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Vehicle</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $slots = $conn->query("SELECT * FROM parking_slots ORDER BY slot_number");
                        while($row = $slots->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['slot_number']); ?></td>
                            <td><?php echo ucfirst($row['slot_type']); ?></td>
                            <td><?php echo htmlspecialchars($row['location']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo strtolower($row['status']); ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $row['vehicle_number'] ? htmlspecialchars($row['vehicle_number']) : 'N/A'; ?></td>
                            <td><?php echo date('M j, g:i A', strtotime($row['last_updated'])); ?></td>
                            <td>
                                <a href="edit_slot.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Interactive Elements -->
<script>
$(document).ready(function() {
    // Status card click handler
    $('.clickable-stat').click(function() {
        const status = $(this).data('status');
        const statusTitle = status.charAt(0).toUpperCase() + status.slice(1);
        $('#statusModalTitle').text(statusTitle + ' Parking Slots');
        
        // Show loading state
        $('#statusModalBody').html(`
            <div class="text-center py-4">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading ${statusTitle} slots...</p>
            </div>
        `);
        
        // Load data via AJAX
        $.ajax({
            url: 'get_slots_by_status.php',
            type: 'GET',
            data: { status: status },
            success: function(response) {
                $('#statusModalBody').html(response);
            },
            error: function() {
                $('#statusModalBody').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Error loading ${statusTitle} slots
                    </div>
                `);
            }
        });
        
        $('#statusModal').modal('show');
    });

    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
});
</script>

<!-- CSS for Interactive Elements -->
<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    border: none;
    text-align: left;
    transition: all 0.3s ease;
}

.clickable-stat {
    cursor: pointer;
}

.clickable-stat:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
}

.stat-icon {
    font-size: 1.8rem;
    color: var(--card-color);
}

.stat-info {
    display: flex;
    flex-direction: column;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: bold;
    line-height: 1;
}

.stat-title {
    font-size: 0.9rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Modal enhancements */
.modal-body {
    max-height: 70vh;
    overflow-y: auto;
}

/* Status badges */
.badge {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.8rem;
    text-transform: capitalize;
}

.bg-available { background-color: #4CAF50; color: white; }
.bg-occupied { background-color: #F44336; color: white; }
.bg-reserved { background-color: #FFC107; color: black; }
.bg-maintenance { background-color: #9E9E9E; color: white; }
</style>

<?php
include 'includes/footer.php';
?>