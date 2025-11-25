<?php
session_start();
include '../includes/config.php';



// Redirect to login if not authenticated
if (!isset($_SESSION['loggedin'])) {
    header('Location: ../login.php');
    exit;
}

// Color mapping for status badges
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
    $sql = "SELECT COUNT(*) as count FROM parking_slots WHERE status = '$status'";
    $stats[$status] = $conn->query($sql)->fetch_assoc()['count'];
}

// Get recent activity
$activity = $conn->query("SELECT * FROM parking_logs ORDER BY timestamp DESC LIMIT 6");
?>

<?php include '../includes/header.php'; ?>

<div class="modern-dashboard">
    <div class="dashboard-header">
        <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
        <p class="last-updated">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
    </div>

    <!-- Stats Overview -->
    <div class="stats-grid">
        <?php foreach ($statuses as $status): ?>
        <div class="stat-card" style="--card-color: <?php echo $statusColors[$status]; ?>">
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
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Main Content -->
    <div class="dashboard-content">
        <!-- Chart Section -->
        <div class="chart-section">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-pie"></i> Parking Distribution</h3>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Section -->
        <div class="activity-section">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Activity</h3>
                </div>
                <div class="card-body">
                    <div class="activity-timeline">
                        <?php while($row = $activity->fetch_assoc()): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker" style="background-color: <?php echo $statusColors[strtolower($row['new_status'])]; ?>">
                                <i class="fas fa-<?php 
                                    echo $row['new_status'] === 'available' ? 'check' : 
                                         ($row['new_status'] === 'occupied' ? 'car' : 
                                         ($row['new_status'] === 'reserved' ? 'clock' : 'tools')); 
                                ?>"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-message">
                                    <strong>Slot <?php echo htmlspecialchars($row['slot_number']); ?></strong> changed to 
                                    <span class="status-badge" style="background-color: <?php echo $statusColors[strtolower($row['new_status'])]; ?>">
                                        <?php echo ucfirst($row['new_status']); ?>
                                    </span>
                                </div>
                                <div class="timeline-meta">
                                    <span class="vehicle-info">
                                        <?php echo $row['vehicle_number'] ? '<i class="fas fa-car"></i> '.htmlspecialchars($row['vehicle_number']) : '<i class="fas fa-ban"></i> No vehicle'; ?>
                                    </span>
                                    <span class="timeline-time">
                                        <i class="far fa-clock"></i> <?php echo date('M j, g:i A', strtotime($row['timestamp'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Parking Distribution Chart
    const ctx = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Available', 'Occupied', 'Reserved', 'Maintenance'],
            datasets: [{
                data: [
                    <?php echo $stats['available']; ?>,
                    <?php echo $stats['occupied']; ?>,
                    <?php echo $stats['reserved']; ?>,
                    <?php echo $stats['maintenance']; ?>
                ],
                backgroundColor: [
                    '#4CAF50',
                    '#F44336',
                    '#FFC107',
                    '#9E9E9E'
                ],
                borderWidth: 0,
                hoverOffset: 15
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.raw || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '70%'
        }
    });
</script>

<style>
/* Add these styles to your assets/css/style.css */
.dashboard-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
    margin-top: 30px;
}

@media (max-width: 1200px) {
    .dashboard-content {
        grid-template-columns: 1fr;
    }
}

.card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    margin-bottom: 25px;
}

.card-header {
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    font-size: 1.2rem;
}

.card-header i {
    margin-right: 10px;
    color: #4361ee;
}

.card-body {
    padding: 20px;
}

.chart-container {
    height: 300px;
    position: relative;
}

.activity-timeline {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.timeline-item {
    display: flex;
    gap: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.timeline-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.timeline-marker {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}

.timeline-content {
    flex: 1;
}

.status-badge {
    padding: 3px 8px;
    border-radius: 4px;
    color: white;
    font-size: 0.8rem;
    font-weight: 500;
}

.timeline-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.85rem;
    color: #666;
    margin-top: 5px;
}

.timeline-meta i {
    margin-right: 5px;
}
</style>

<?php include '../includes/footer.php'; ?>