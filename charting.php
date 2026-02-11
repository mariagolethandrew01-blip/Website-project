<?php
require_once 'config.php';
requireAdmin();

// Fetch chart data
$chart_data = $conn->query("SELECT * FROM chart_data ORDER BY FIELD(month, 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun')");
$labels = [];
$enrollments = [];
$revenues = [];

while($row = $chart_data->fetch_assoc()) {
    $labels[] = $row['month'];
    $enrollments[] = $row['enrollments'];
    $revenues[] = $row['revenue'];
}
?>

<?php include 'includes/header.php'; ?>

<h1>Analytics Dashboard</h1>
<p>Platform performance and statistics</p>

<div class="chart-row">
    <div class="chart-container">
        <h2>Monthly Enrollments</h2>
        <div style="height: 400px;">
            <canvas id="enrollmentChart"></canvas>
        </div>
    </div>
    
    <div class="chart-container">
        <h2>Revenue Overview</h2>
        <div style="height: 400px;">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
</div>

<div class="row">
    <div class="col">
        <div class="chart-container">
            <h2>Course Distribution</h2>
            <div style="height: 400px;">
                <canvas id="progressChart"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col">
        <div class="card">
            <h2>Key Metrics</h2>
            <div style="padding: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; 
                          padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 15px;">
                    <div>
                        <h3 style="margin: 0; color: #4a6fa5;">Average Enrollment Rate</h3>
                        <p style="margin: 5px 0 0 0; color: #666;">Monthly average</p>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 2rem; font-weight: bold; color: #4a6fa5;">+15%</span>
                        <p style="margin: 5px 0 0 0; color: #666;">vs last month</p>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; 
                          padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 15px;">
                    <div>
                        <h3 style="margin: 0; color: #4fc3a1;">Completion Rate</h3>
                        <p style="margin: 5px 0 0 0; color: #666;">Course completion</p>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 2rem; font-weight: bold; color: #4fc3a1;">72%</span>
                        <p style="margin: 5px 0 0 0; color: #666;">+5% improvement</p>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; 
                          padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div>
                        <h3 style="margin: 0; color: #ff9800;">User Satisfaction</h3>
                        <p style="margin: 5px 0 0 0; color: #666;">Based on reviews</p>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 2rem; font-weight: bold; color: #ff9800;">4.8/5</span>
                        <p style="margin: 5px 0 0 0; color: #666;">Excellent</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card" style="margin-top: 30px;">
    <h2>Export Data</h2>
    <div style="display: flex; gap: 15px; margin-top: 20px;">
        <button class="btn btn-primary" onclick="exportData('csv')">
            <i class="fas fa-file-csv"></i> Export as CSV
        </button>
        <button class="btn btn-success" onclick="exportData('pdf')">
            <i class="fas fa-file-pdf"></i> Export as PDF
        </button>
        <button class="btn btn-warning" onclick="exportData('excel')">
            <i class="fas fa-file-excel"></i> Export as Excel
        </button>
    </div>
</div>

<script>
// Pass PHP data to JavaScript
const chartLabels = <?php echo json_encode($labels); ?>;
const enrollmentData = <?php echo json_encode($enrollments); ?>;
const revenueData = <?php echo json_encode($revenues); ?>;

function exportData(format) {
    alert(`Exporting data as ${format.toUpperCase()}...`);
    // In a real application, this would make an AJAX call to generate and download the file
}
</script>

<?php include 'includes/footer.php'; ?>