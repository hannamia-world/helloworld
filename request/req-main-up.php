<?php
    include 'connection.php';
    session_start();

    // Check login from main system
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        header("Location: ../../auth-login");
        exit;
    }

    $username = $_SESSION["user"] ?? '';
    $usertype = $_SESSION["utype"] ?? '';

    // ============================================
    // ACCESS CONTROL - USING tbl_request_users
    // ============================================

    $role_query = mysqli_query($con, 
        "SELECT gsrs_role, division_id 
        FROM tbl_request_users 
        WHERE emp_id = '$username' AND is_active = 1"
    );
    $role_data = mysqli_fetch_assoc($role_query);

    if ($role_data) {
        $gsrs_role = $role_data['gsrs_role'];
        $user_division = $role_data['division_id'];
    } else {
        // Fallback to main system usertype
        $admin_types = ['AsecFO', 'UsecFO', 'Admin', 'admin', 'S. Admin', 'S. Chief'];
        $division_types = ['D. Chief', 'Deputy', 'Division', 'division', 'OIC', 'oic'];
        
        if (in_array($usertype, $admin_types)) {
            $gsrs_role = 'System Admin';
            $user_division = null;
        } elseif (in_array($usertype, $division_types)) {
            $gsrs_role = 'Division Approver';
            $user_division = null;
        } else {
            $gsrs_role = 'User';
            $user_division = null;
        }
    }

    $_SESSION['gsrs_role'] = $gsrs_role;
    $_SESSION['user_division'] = $user_division;

    $is_admin = ($gsrs_role === 'System Admin');
    $is_division = ($gsrs_role === 'Division Approver');

    // Show "Other" menu only to admin/division
    $show_other_menu = $is_admin || $is_division;

    $main_db_name = 'db_travel'; // <-- Change this to actual main database name

        $main_db_name = 'db_travel'; // <-- Change this to actual main database name

        $a = mysqli_query($con, "SELECT f_name, m_name, l_name 
                                        FROM {$main_db_name}.tbl_empdetails 
                                        WHERE emp_id = '$username'") 
                    or die (mysqli_error($con));
                $aa = mysqli_fetch_array($a, MYSQLI_NUM);
                $fullname = $aa[0] . ' ' . $aa[2];


                

        // Calculate statistics for admin dashboard
        $statsQuery = "SELECT 
            COUNT(*) as total_requests,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN status = 'Ongoing' THEN 1 ELSE 0 END) as ongoing_count,
            SUM(CASE WHEN status = 'Done' THEN 1 ELSE 0 END) as done_count,
            SUM(CASE WHEN assigned_to IS NOT NULL AND assigned_to != '' THEN 1 ELSE 0 END) as assigned_count,
            SUM(CASE WHEN (assigned_to IS NULL OR assigned_to = '') AND status = 'Pending' THEN 1 ELSE 0 END) as unassigned_count
        FROM maintenance_requests";
        $statsResult = mysqli_query($con, $statsQuery);
        $stats = mysqli_fetch_assoc($statsResult);

        // Get today's requests
        $today = date('Y-m-d');
        $todayQuery = "SELECT COUNT(*) as today_count FROM maintenance_requests WHERE request_date = '$today'";
        $todayResult = mysqli_query($con, $todayQuery);
        $todayStats = mysqli_fetch_assoc($todayResult);

        // Get pending that need assignment (older than 1 day)
        $oldPendingQuery = "SELECT COUNT(*) as old_pending FROM maintenance_requests 
                            WHERE status = 'Pending' 
                            AND (assigned_to IS NULL OR assigned_to = '') 
                            AND request_date < DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $oldPendingResult = mysqli_query($con, $oldPendingQuery);
        $oldPendingStats = mysqli_fetch_assoc($oldPendingResult);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/svg+xml" href="/vite.svg" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <?php include "assets/css/style.php"?>

    <title>DENR9 IIS - Building Services Admin</title>
    
    
</head>

<body>

    <?php include "assets/layout/header.php"?>


    <!-- Welcome -->
    <section class="welcome-section">
        <div class="container">
            <h1 class="welcome-text">Welcome! <?php echo htmlspecialchars($fullname); ?></h1>
            <p style="color: rgba(255,255,255,0.8); font-size: 14px; margin-top: 5px;">
                Building Services Administration • <?php echo date('F d, Y'); ?>
                <?php if ($is_admin): ?>
                    <span style="background: #e74c3c; color: white; padding: 2px 10px; border-radius: 12px; font-size: 11px; margin-left: 10px;">System Admin</span>
                <?php elseif ($is_division): ?>
                    <span style="background: #4a9dae; color: white; padding: 2px 10px; border-radius: 12px; font-size: 11px; margin-left: 10px;">Division Approver</span>
                <?php endif; ?>
            </p>
        </div>
    </section>

    <!-- Main -->
    <main class="main-content">
        <div class="container flex-container">
            <!-- Sidebar -->
            <div class="sidebar" id="sidebar">
                <h1>Building Services Request</h1>
                <?php include "assets/layout/sidebar.php"?>


            <!-- Main Content -->
            <div class="main-content-inner">

                <!-- Statistics Dashboard - Admin Focused -->
                <div class="stats-container">
                    <div class="stat-card total">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Total Requests</div>
                                <div class="stat-value"><?php echo $stats['total_requests'] ?? 0; ?></div>
                                <div class="stat-trend">All maintenance records</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card unassigned">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Needs Assignment</div>
                                <div class="stat-value"><?php echo $stats['unassigned_count'] ?? 0; ?></div>
                                <div class="stat-trend <?php echo ($stats['unassigned_count'] > 3) ? 'negative' : 'positive'; ?>">
                                    <i class="fas fa-<?php echo ($stats['unassigned_count'] > 3) ? 'exclamation-circle' : 'check'; ?>"></i>
                                    <?php echo ($stats['unassigned_count'] > 3) ? 'Action needed' : 'Up to date'; ?>
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card pending">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Pending</div>
                                <div class="stat-value"><?php echo $stats['pending_count'] ?? 0; ?></div>
                                <div class="stat-trend warning">
                                    <i class="fas fa-clock"></i>
                                    Awaiting action
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card ongoing">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">In Progress</div>
                                <div class="stat-value"><?php echo $stats['ongoing_count'] ?? 0; ?></div>
                                <div class="stat-trend">
                                    <i class="fas fa-spinner fa-spin"></i>
                                    Active work orders
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-tools"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card done">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Completed</div>
                                <div class="stat-value"><?php echo $stats['done_count'] ?? 0; ?></div>
                                <div class="stat-trend positive">
                                    <i class="fas fa-chart-line"></i>
                                    This month
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card today">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Today's Requests</div>
                                <div class="stat-value"><?php echo $todayStats['today_count'] ?? 0; ?></div>
                                <div class="stat-trend">
                                    <i class="fas fa-calendar-day"></i>
                                    New today
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alert Banner for Old Unassigned Requests -->
                <?php if ($oldPendingStats['old_pending'] > 0): ?>
                <div class="alert-banner <?php echo ($oldPendingStats['old_pending'] > 5) ? 'critical alert-pulse' : ''; ?>">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="alert-content">
                        <div class="alert-title"><?php echo $oldPendingStats['old_pending']; ?> Request(s) Need Immediate Attention</div>
                        <div class="alert-text">These requests have been pending for more than 24 hours without technician assignment.</div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section Header -->
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-tasks"></i>
                        Request Management
                    </h2>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <span style="font-size: 13px; color: #6b7280;">
                            <i class="fas fa-info-circle"></i> Click <i class="fas fa-edit" style="color: #f59e0b;"></i> to assign technician & update details
                        </span>
                    </div>
                </div>

                <!-- Quick Filters -->
                <div class="quick-filters">
                    <button class="quick-filter active" onclick="filterByStatus('', this)">All Requests</button>
                    <button class="quick-filter" onclick="filterByStatus('Pending', this)">Pending</button>
                    <button class="quick-filter" onclick="filterByStatus('Ongoing', this)">In Progress</button>
                    <button class="quick-filter" onclick="filterByStatus('Done', this)">Completed</button>
                </div>

                <!-- Controls -->
                <div class="controls-wrapper">
                    <div class="calendar-box">
                        <label><i class="fas fa-calendar-alt"></i> View Schedule:</label>
                        <input type="date" id="calendarFilter">
                    </div>

                    <div class="table-controls">
                        <input type="text" id="searchInput" placeholder="🔍 Search requestor, repair type, or location...">
                        <select id="filterType">
                            <option value="">All Repair Types</option>
                            <?php
                                $query = "SELECT repair_name FROM tbl_repair_types WHERE is_active = 1 ORDER BY repair_name";
                                $result = mysqli_query($con, $query);
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<option value='".$row['repair_name']."'>".$row['repair_name']."</option>";
                                }
                            ?>
                        </select>
                        <select id="filterStatus">
                            <option value="">All Status</option>
                            <option>Pending</option>
                            <option>Ongoing</option>
                            <option>Done</option>
                        </select>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Requestor</th>
                                <th>Type of Repair</th>
                                <th>Location</th>
                                <th>Assigned To</th>
                                <th>Request Date</th>
                                <th>Status</th>
                                <th style="text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="requestTable">
                            <?php
                                $query = "SELECT 
                                            mr.id, 
                                            mr.user_name, 
                                            mr.repair_id,
                                            rt.repair_name,
                                            mr.division_id,
                                            mr.section_id,        
                                            mr.status, 
                                            mr.request_date, 
                                            mr.request_time, 
                                            mr.assigned_to, 
                                            td.division_name,
                                            ts.section_name,    
                                            mr.complaint, 
                                            mr.job_location, 
                                            mr.indoor_serial, 
                                            mr.outdoor_serial, 
                                            mr.model_no
                                        FROM maintenance_requests mr
                                        LEFT JOIN tbl_repair_types rt ON mr.repair_id = rt.repair_id
                                        LEFT JOIN tbl_divisions td ON mr.division_id = td.division_id
                                        LEFT JOIN tbl_sections ts ON mr.section_id = ts.section_id
                                        ORDER BY mr.request_date DESC, mr.request_time DESC";

                                $result = mysqli_query($con, $query);
                                $count = 1;

                                if ($result && mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $isUnassigned = empty($row['assigned_to']);
                                        $rowClass = $isUnassigned && $row['status'] == 'Pending' ? 'style="background: #fff5f5;"' : '';
                                        
                                        echo "<tr {$rowClass}>";
                                        echo "<td><strong>#{$count}</strong></td>";
                                        echo "<td>
                                                <div style='font-weight: 600; color: #1f2937;'>{$row['user_name']}</div>
                                                <div style='font-size: 12px; color: #6b7280;'>{$row['division_name']} • {$row['section_name']}</div>
                                            </td>";
                                        echo "<td>{$row['repair_name']}</td>";
                                        echo "<td style='font-size: 13px;'>{$row['job_location']}</td>";
                                        
                                        // Assignment display
                                        if ($isUnassigned) {
                                            echo "<td>
                                                    <span class='assignment-status unassigned'>
                                                        <i class='fas fa-user-plus'></i> Unassigned
                                                    </span>
                                                  </td>";
                                            echo "<tr data-date='{$row['request_date']}' {$rowClass}>";
                                        } else {
                                            echo "<td>
                                                    <span class='assignment-status assigned'>
                                                        <i class='fas fa-user-check'></i> {$row['assigned_to']}
                                                    </span>
                                                  </td>";
                                        }
                                        
                                        echo "<td style='font-size: 13px;'>" . date("M d, Y", strtotime($row['request_date'])) . "</td>";

                                        // Status with colored label
                                        $statusClass = '';
                                        $statusIcon = '';
                                        switch (strtolower($row['status'])) {
                                            case 'pending':
                                                $statusClass = 'pending';
                                                $statusIcon = 'fa-clock';
                                                break;
                                            case 'ongoing':
                                                $statusClass = 'ongoing';
                                                $statusIcon = 'fa-spinner';
                                                break;
                                            case 'done':
                                                $statusClass = 'done';
                                                $statusIcon = 'fa-check';
                                                break;
                                            default:
                                                $statusClass = '';
                                                $statusIcon = 'fa-circle';
                                        }
                                        echo "<td><span class='status {$statusClass}'><i class='fas {$statusIcon}' style='font-size: 10px;'></i> ".htmlspecialchars($row['status'])."</span></td>";

                                        // Action buttons
                                        echo "<td style='text-align:center;'>
                                                    <!-- View Button -->
                                                    <button class='action-btn view' 
                                                        data-user='{$row['user_name']}'
                                                        data-repair='{$row['repair_name']}'
                                                        data-division='{$row['division_name']}'
                                                        data-section='{$row['section_name']}'
                                                        data-complaint='{$row['complaint']}'
                                                        data-job='{$row['job_location']}'
                                                        data-date='{$row['request_date']}'
                                                        data-time='".date("h:i A", strtotime($row['request_time']))."'
                                                        data-assigned='{$row['assigned_to']}'
                                                        data-indoor='{$row['indoor_serial']}'
                                                        data-outdoor='{$row['outdoor_serial']}'
                                                        data-model='{$row['model_no']}'
                                                        title='View Details'>
                                                        <i class='fas fa-eye'></i>                                                    
                                                    </button>

                                                    <!-- Edit/Assign Button -->
                                                    <button class='action-btn edit'
                                                        data-id='{$row['id']}'
                                                        data-assigned='{$row['assigned_to']}'
                                                        data-indoor='{$row['indoor_serial']}'
                                                        data-outdoor='{$row['outdoor_serial']}'
                                                        data-model='{$row['model_no']}'
                                                        title='".($isUnassigned ? 'Assign Technician' : 'Update Details')."'>
                                                        <i class='fas ".($isUnassigned ? 'fa-user-plus' : 'fa-edit')."'></i>
                                                    </button>

                                                    <!-- Delete Button -->
                                                    <button class='action-btn delete' data-id='{$row['id']}' title='Delete Request'>
                                                        <i class='fas fa-trash-alt'></i>
                                                    </button>
                                                </td>";
                                        
                                                echo "</tr>";
                                                $count++;
                                            }
                                    } else {
                                        echo "<tr><td colspan='8'>
                                                <div class='empty-state'>
                                                    <div class='empty-state-icon'>📋</div>
                                                    <h3>No maintenance requests found</h3>
                                                    <p>All requests will appear here once submitted by users.</p>
                                                </div>
                                              </td></tr>";
                                    }
                            ?>

                            <tr id="noRecordRow" style="display:none;">
                                <td colspan="8" style="text-align:center; padding: 48px 24px;">
                                    <div class='empty-state'>
                                        <div class='empty-state-icon'>🔍</div>
                                        <h3>No matching records found</h3>
                                        <p>Try adjusting your search or filter criteria.</p>
                                    </div>
                                </td>
                            </tr>

                        </tbody>


                    </table>
                </div>

            </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-left">
                <strong>DENR Region IX – Integrated Information System</strong><br>
                © 2026 Department of Environment and Natural Resources. All rights reserved.
            </div>

            <div class="footer-right">
                Developed by ICT Unit • Version 1.0
            </div>
        </div>
    </footer>


    <!-- View Modal - Admin Version -->
    <div id="viewModal" class="modal" style="display:none;">
        <div class="modal-content" style="width: 650px; max-width: 90%;">
            <div class="modal-header">
                <span><i class="fas fa-info-circle"></i> Maintenance Request Details</span>
                <button class="close-btn" onclick="document.getElementById('viewModal').style.display='none'">&times;</button>
            </div>
            
            <div class="view-modal-body">
                <!-- Requestor Info Section -->
                <div class="detail-section requestor">
                    <h4><i class="fas fa-user"></i> Requestor Information</h4>
                    <div class="detail-row">
                        <span class="detail-label">Requested By</span>
                        <span class="detail-value highlight" id="viewUser"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Division / Office</span>
                        <span class="detail-value" id="viewDivision"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Section</span>
                        <span class="detail-value" id="viewSection"></span>
                    </div>
                </div>

                <!-- Issue Details Section -->
                <div class="detail-section issue">
                    <h4><i class="fas fa-exclamation-circle"></i> Issue Details</h4>
                    <div class="detail-row">
                        <span class="detail-label">Repair Type</span>
                        <span class="detail-value warning" id="viewRepairType"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Job Location</span>
                        <span class="detail-value" id="viewJobLoc"></span>
                    </div>
                    <div class="detail-row" style="flex-direction: column; align-items: flex-start; gap: 8px; margin-top: 8px;">
                        <span class="detail-label">Complaint Description</span>
                        <span class="detail-value" id="viewComplaint" style="font-style: italic; color: #92400e; background: white; padding: 12px; border-radius: 6px; width: 100%; margin-top: 4px; text-align: left;"></span>
                    </div>
                </div>

                <!-- Schedule Section -->
                <div class="detail-section schedule">
                    <h4><i class="fas fa-calendar-alt"></i> Schedule Information</h4>
                    <div class="detail-row">
                        <span class="detail-label">Request Date</span>
                        <span class="detail-value" id="viewDate"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Request Time</span>
                        <span class="detail-value" id="viewTime"></span>
                    </div>
                </div>

                <!-- Technical/Admin Section -->
                <div class="detail-section technical">
                    <h4><i class="fas fa-user-cog"></i> Assignment & Technical Details</h4>
                    <div class="detail-row">
                        <span class="detail-label">Assigned Technician</span>
                        <span class="detail-value success" id="viewAssigned" style="font-size: 14px;"></span>
                    </div>
                    
                    <div class="serial-grid">
                        <div class="serial-item">
                            <div class="serial-label">Indoor Serial No.</div>
                            <div class="serial-value" id="viewIndoor">N/A</div>
                        </div>
                        <div class="serial-item">
                            <div class="serial-label">Outdoor Serial No.</div>
                            <div class="serial-value" id="viewOutdoor">N/A</div>
                        </div>
                        <div class="serial-item">
                            <div class="serial-label">Model Number</div>
                            <div class="serial-value" id="viewModel">N/A</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div style="padding: 16px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; text-align: right;">
                <button onclick="document.getElementById('viewModal').style.display='none'" style="padding: 10px 20px; background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-check"></i> Close
                </button>
            </div>
        </div>
    </div>


    <!-- Edit/Assign Modal - Admin Version -->
    <div class="modal" id="editModal">
        <div class="modal-content grid-modal">
            <div class="modal-header">
                <span><i class="fas fa-user-cog"></i> Assign Technician & Update Details</span>
                <button class="close-btn" onclick="document.getElementById('editModal').style.display='none'">&times;</button>
            </div>

            <form method="POST" action="function.php">
                <input type="hidden" name="id" id="e_id">

                <div style="padding: 24px;">
                    <div class="modal-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">

                        <div class="form-group" style="grid-column: span 2;">
                            <label>Assigned Technician <span style="color: #ef4444;">*</span></label>
                            <input type="text" id="e_assigned" name="assigned_to" placeholder="Enter technician name" required style="width: 100%;">
                        </div>

                        <div class="form-group">
                            <label>Indoor Serial No.</label>
                            <input type="text" id="e_indoor_serial" name="indoor_serial" placeholder="e.g., ABC123456">
                        </div>

                        <div class="form-group">
                            <label>Outdoor Serial No.</label>
                            <input type="text" id="e_outdoor_serial" name="outdoor_serial" placeholder="e.g., XYZ789012">
                        </div>

                        <div class="form-group">
                            <label>Model Number</label>
                            <input type="text" id="e_model_no" name="model_no" placeholder="e.g., Split Type 2HP">
                        </div>

                        <div class="form-group">
                            <label>Status <span style="color: #ef4444;">*</span></label>
                            <select name="status" style="padding: 7px; border-radius: 8px; border: 2px solid #e5e7eb; width: 100%; background: white;">
                                <option value="Pending">Pending</option>
                                <option value="Ongoing">Ongoing</option>
                            </select>
                        </div>

                    </div>
                </div>

                <div class="modal-actions" style="padding: 0 24px 24px;">
                    <button type="submit" name="update_request_admin">
                        <i class="fas fa-save"></i> Save Assignment
                    </button>
                    <button type="button" class="btn-close" id="editClose">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>

            </form>
        </div>
    </div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // View Modal
    document.addEventListener("click", function(e) {
        const viewBtn = e.target.closest(".action-btn.view");
        if (viewBtn) {
            document.getElementById("viewUser").textContent = viewBtn.dataset.user;
            document.getElementById("viewRepairType").textContent = viewBtn.dataset.repair;
            document.getElementById("viewDivision").textContent = viewBtn.dataset.division;
            document.getElementById("viewSection").textContent = viewBtn.dataset.section;
            document.getElementById("viewComplaint").textContent = viewBtn.dataset.complaint;
            document.getElementById("viewJobLoc").textContent = viewBtn.dataset.job;
            document.getElementById("viewDate").textContent = viewBtn.dataset.date;
            document.getElementById("viewTime").textContent = viewBtn.dataset.time;

            document.getElementById("viewAssigned").textContent = viewBtn.dataset.assigned || 'Not Assigned';
            document.getElementById("viewIndoor").textContent = viewBtn.dataset.indoor || 'N/A';
            document.getElementById("viewOutdoor").textContent = viewBtn.dataset.outdoor || 'N/A';
            document.getElementById("viewModel").textContent = viewBtn.dataset.model || 'N/A';

            // show modal
            document.getElementById("viewModal").style.display = "flex";
            document.getElementById("viewModal").style.justifyContent = "center";
            document.getElementById("viewModal").style.alignItems = "center";
        }

        // Close modal
        if (e.target.closest('.close-btn') || e.target.id === "viewModal") {
            document.getElementById("viewModal").style.display = "none";
        }
    });

    // Edit/Assign Modal
    document.querySelectorAll('.edit').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('e_id').value = this.dataset.id;
            document.getElementById('e_indoor_serial').value = this.dataset.indoor || '';
            document.getElementById('e_outdoor_serial').value = this.dataset.outdoor || '';
            document.getElementById('e_model_no').value = this.dataset.model || '';
            document.getElementById('e_assigned').value = this.dataset.assigned || '';

            document.getElementById('editModal').style.display = 'block';
        });
    });

    document.getElementById('editClose').addEventListener('click', () => {
        document.getElementById('editModal').style.display = 'none';
    });

    // Close modal when clicking outside
    window.addEventListener('click', (e) => {
        if (e.target === document.getElementById('editModal')) {
            document.getElementById('editModal').style.display = 'none';
        }
    });

    // Delete Modal 
    document.querySelectorAll(".delete").forEach(button => {
        button.addEventListener("click", function() {
            let id = this.getAttribute("data-id");
            let row = this.closest("tr");

            Swal.fire({
                title: "Delete Request?",
                text: "This maintenance record will be permanently deleted!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#ef4444",
                cancelButtonColor: "#6b7280",
                confirmButtonText: "Yes, delete it!",
                cancelButtonText: "Cancel",
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch("function.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: "id=" + id + "&delete_request=1"
                    })
                    .then(response => response.text())
                    .then(data => {
                        if (data === "success") {
                            row.remove();
                            Swal.fire({
                                title: "Deleted!",
                                text: "The maintenance request has been removed.",
                                icon: "success",
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire({
                                title: "Error!",
                                text: "Something went wrong while deleting the record.",
                                icon: "error"
                            });
                        }
                    });
                }
            });
        });
    });

    // ============================================
    // FILTER FUNCTIONALITY - FIXED VERSION
    // ============================================
    
    const filterType = document.getElementById("filterType");
    const filterStatus = document.getElementById("filterStatus");
    const searchInput = document.getElementById("searchInput");
    const calendarFilter = document.getElementById("calendarFilter");
    const table = document.getElementById("requestTable");
    const rows = table.getElementsByTagName("tr");
    const noRecordRow = document.getElementById("noRecordRow");

    // Unified filter function
    function filterTable() {
        const search = searchInput.value.toLowerCase();
        const type = filterType.value.toLowerCase();
        const status = filterStatus.value.toLowerCase();
        const dateValue = calendarFilter.value;

        let visibleCount = 0;

        for (let row of rows) {
            if (row.id === "noRecordRow") continue;

            const user = row.cells[1]?.innerText.toLowerCase() || "";
            const repair = row.cells[2]?.innerText.toLowerCase() || "";
            const location = row.cells[3]?.innerText.toLowerCase() || "";
            const assigned = row.cells[4]?.innerText.toLowerCase() || "";
            const dateCell = row.cells[5];
            const rowStatus = row.cells[6]?.innerText.toLowerCase() || "";

            // Search filter (matches requestor, repair type, location, or assigned)
            let matchSearch = user.includes(search) || repair.includes(search) || location.includes(search) || assigned.includes(search);
            
            // Type filter
            let matchType = !type || repair.includes(type);
            
            // Status filter
            let matchStatus = !status || rowStatus.includes(status);
            
            // Date filter
            let matchDate = true;
            if (dateValue && dateCell) {
                const cellText = dateCell.textContent.trim();
                const cellDate = new Date(cellText);
                const selectedDate = new Date(dateValue);
                matchDate = cellDate.toDateString() === selectedDate.toDateString();
            }

            if (matchSearch && matchType && matchStatus && matchDate) {
                row.style.display = "";
                visibleCount++;
            } else {
                row.style.display = "none";
            }
        }

        noRecordRow.style.display = (visibleCount === 0) ? "" : "none";
    }

    // Event listeners for filters
    searchInput.addEventListener("keyup", filterTable);
    filterType.addEventListener("change", filterTable);
    filterStatus.addEventListener("change", filterTable);
    calendarFilter.addEventListener("change", filterTable);

    // Quick filter buttons - FIXED VERSION
    window.filterByStatus = function(status, clickedBtn) {
        // Remove active class from all buttons
        document.querySelectorAll('.quick-filter').forEach(btn => btn.classList.remove('active'));
        
        // Add active class to clicked button
        if (clickedBtn) {
            clickedBtn.classList.add('active');
        }
        
        // Set the status filter value
        filterStatus.value = status;
        
        // Trigger the filter
        filterTable();
    };

    // Filter by assignment status
    window.filterByAssignment = function(type, clickedBtn) {
        // Remove active class from all buttons
        document.querySelectorAll('.quick-filter').forEach(btn => btn.classList.remove('active'));
        
        // Add active class to clicked button
        if (clickedBtn) {
            clickedBtn.classList.add('active');
        }
        
        let visibleCount = 0;
        for (let row of rows) {
            if (row.id === "noRecordRow") continue;
            
            const assigned = row.cells[4]?.innerText.toLowerCase() || "";
            let isUnassigned = assigned.includes('unassigned');
            
            if (type === 'unassigned' && isUnassigned) {
                row.style.display = "";
                visibleCount++;
            } else if (type === 'all') {
                row.style.display = "";
                visibleCount++;
            } else {
                row.style.display = "none";
            }
        }
        noRecordRow.style.display = (visibleCount === 0) ? "" : "none";
    };

});
</script>


</body>

</html>