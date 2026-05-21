<?php
    date_default_timezone_set('Asia/Manila');

    session_start();

    // Check login from main system
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        header("Location: ../../auth-login");
        exit;
    }

    $username = $_SESSION["user"] ?? '';
    $usertype = $_SESSION["utype"] ?? '';

    // Connect to YOUR GSRS database
    include 'connection.php';

    $main_db_name = 'db_travel';

    // Get employee name from MAIN SYSTEM database
    $a = mysqli_query($con, "SELECT f_name, m_name, l_name 
                            FROM {$main_db_name}.tbl_empdetails 
                            WHERE emp_id = '$username'") 
        or die (mysqli_error($con));
    $aa = mysqli_fetch_array($a, MYSQLI_NUM);
    $fullname = $aa[0] . ' ' . $aa[2];

    // ============================================
    // ACCESS CONTROL LOGIC - USING tbl_request_users
    // ============================================

    // Check if user exists in tbl_request_users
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

        include 'connection.php';

        $main_db_name = 'db_travel'; // <-- Change this to actual main database name

        $a = mysqli_query($con, "SELECT f_name, m_name, l_name 
                                FROM {$main_db_name}.tbl_empdetails 
                                WHERE emp_id = '$username'") 
            or die (mysqli_error($con));
        $aa = mysqli_fetch_array($a, MYSQLI_NUM);
        $fullname = $aa[0] . ' ' . $aa[2];

    // Calculate statistics...
    $statsQuery = "SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'Ongoing' THEN 1 ELSE 0 END) as ongoing_count,
        SUM(CASE WHEN status = 'Done' THEN 1 ELSE 0 END) as done_count,
        SUM(CASE WHEN request_date = CURDATE() THEN 1 ELSE 0 END) as today_count
    FROM maintenance_requests 
    WHERE emp_id = '$username'";

    $statsResult = mysqli_query($con, $statsQuery);
    $stats = mysqli_fetch_assoc($statsResult);

    // Get recent activity (last 7 days)
    $lastWeek = date('Y-m-d', strtotime('-7 days'));
    $weekQuery = "SELECT COUNT(*) as week_count 
            FROM maintenance_requests 
            WHERE request_date >= '$lastWeek' 
            AND emp_id = '$username'";
            
    $weekResult = mysqli_query($con, $weekQuery);
    $weekStats = mysqli_fetch_assoc($weekResult);

    // Get completion rate
    $completionRate = ($stats['total_requests'] > 0) ? round(($stats['done_count'] / $stats['total_requests']) * 100) : 0;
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

    <title>DENR9 IIS - Building Maintenance</title>
    
 
</head>

<body>

    <?php include "assets/layout/header.php"?>


    <!-- Welcome -->
    <section class="welcome-section">
        <div class="container">
            <h1 class="welcome-text">Welcome! <?php echo htmlspecialchars($fullname); ?></h1>
            <p style="color: rgba(255,255,255,0.8); font-size: 14px; margin-top: 5px;">
                Building Maintenance Portal • <?php echo date('F d, Y'); ?>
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
                <div class="sidebar" id="sidebar">
                <h1>Building Maintenance</h1>
                <?php include "assets/layout/sidebar.php"?>
                

            <!-- Main Content -->
            <div class="main-content-inner">

                <!-- Statistics Dashboard - User Focused -->
                <div class="stats-container">
                    <div class="stat-card total">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">My Total Requests</div>
                                <div class="stat-value"><?php echo $stats['total_requests'] ?? 0; ?></div>
                                <div class="stat-trend">All time submissions</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card pending">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Pending Approval</div>
                                <div class="stat-value"><?php echo $stats['pending_count'] ?? 0; ?></div>
                                <div class="stat-trend">
                                    <i class="fas fa-clock"></i>
                                    Awaiting assignment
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
                                    Being serviced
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
                                <div class="progress-bar-container">
                                    <div class="progress-bar-bg">
                                        <div class="progress-bar-fill" style="width: <?php echo $completionRate; ?>%"></div>
                                    </div>
                                </div>
                                <div class="stat-trend positive" style="margin-top: 4px;">
                                    <?php echo $completionRate; ?>% completion rate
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
                                <div class="stat-label">Submitted Today</div>
                                <div class="stat-value"><?php echo $stats['today_count'] ?? 0; ?></div>
                                <div class="stat-trend">
                                    <i class="fas fa-calendar-day"></i>
                                    <?php echo $weekStats['week_count'] ?? 0; ?> this week
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Header -->
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-building"></i>
                        My Maintenance Requests
                    </h2>
                    <button class="action-btn add" id="addBtn">
                        <i class="fas fa-plus"></i> New Request
                    </button>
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
                        <input type="text" id="searchInput" placeholder="🔍 Search by repair type, location, or status...">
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
                                <th>Request Details</th>
                                <th>Type of Repair</th>
                                <th>Location</th>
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
                                        WHERE mr.emp_id = '$username'  
                                        ORDER BY mr.request_date DESC, mr.request_time DESC";
                                        
                                $result = mysqli_query($con, $query);
                                $count = 1;

                                if ($result && mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        // ADD data-date ATTRIBUTE HERE
                                        echo "<tr data-date='{$row['request_date']}'>";
                                        echo "<td><strong>#{$count}</strong></td>";

                                        echo "<td>
                                                <div style='font-weight: 600; color: #1f2937;'>{$row['user_name']}</div>
                                                <div style='font-size: 12px; color: #6b7280;'>{$row['division_name']} • {$row['section_name']}</div>
                                            </td>";

                                        echo "<td>
                                                <span style='display: inline-flex; align-items: center; gap: 6px;'>
                                                    <i class='fas fa-wrench' style='color: #4a9dae;'></i>
                                                    {$row['repair_name']}
                                                </span>
                                            </td>";

                                        echo "<td style='font-size: 13px;'>{$row['job_location']}</td>";

                                        echo "<td style='font-size: 13px;'>" 
                                            . date("M d, Y", strtotime($row['request_date'])) . 
                                            "<br><small style='color: #6b7280;'>" 
                                            . date("h:i A", strtotime($row['request_time'])) . 
                                            "</small></td>";

                                        // Status styling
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
                                        }

                                        echo "<td><span class='status {$statusClass}'><i class='fas {$statusIcon}'></i> {$row['status']}</span></td>";

                                        echo "<td style='text-align:center;'>
                                                <button class='action-btn view' 
                                                    data-user='{$row['user_name']}'
                                                    data-repair='{$row['repair_name']}'
                                                    data-repairid='{$row['repair_id']}'
                                                    data-division='{$row['division_name']}'
                                                    data-section='{$row['section_name']}'
                                                    data-complaint='{$row['complaint']}'
                                                    data-job='{$row['job_location']}'
                                                    data-date='{$row['request_date']}'
                                                    data-time='".date("h:i A", strtotime($row['request_time']))."'
                                                    data-assigned='{$row['assigned_to']}'
                                                    data-indoor='{$row['indoor_serial']}'
                                                    data-outdoor='{$row['outdoor_serial']}'
                                                    data-model='{$row['model_no']}'>
                                                    <i class='fas fa-eye'></i>
                                                </button>

                                                <button class='action-btn edit'
                                                    data-id='{$row['id']}'
                                                    data-repairid='{$row['repair_id']}'
                                                    data-divisionid='{$row['division_id']}'
                                                    data-sectionid='{$row['section_id']}'
                                                    data-complaint='{$row['complaint']}'
                                                    data-job='{$row['job_location']}'>
                                                    <i class='fas fa-edit'></i>
                                                </button>

                                                <button class='action-btn delete' data-id='{$row['id']}'>
                                                    <i class='fas fa-trash-alt'></i>
                                                </button>
                                            </td>";

                                        echo "</tr>";
                                        $count++;
                                    }
                                }
                            ?>
                            <tr id="noRecordRow" style="display:none;">
                                <td colspan="7" style="text-align:center; padding: 48px 24px;">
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

    <!-- Add Request Modal -->
    <div class="modal" id="addModal">
        <div class="modal-content grid-modal">
            <div class="modal-header">
                <span><i class="fas fa-plus-circle"></i> Submit Maintenance Request</span>
                <button class="close-btn" onclick="document.getElementById('addModal').style.display='none'">&times;</button>
            </div>

            <form method="POST" enctype="multipart/form-data" action="function.php">
                <div class="modal-grid" style="padding: 24px;">

                    <div class="form-group">
                        <label for="requestType">Type of Repair <span class="required">*</span></label>
                        <select id="requestType" name="repair_id" required>
                            <option value="">Select repair type</option>
                            <?php
                                $query = "SELECT repair_id, repair_name FROM tbl_repair_types WHERE is_active = 1 ORDER BY repair_name";
                                $result = mysqli_query($con, $query);

                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<option value='".$row['repair_id']."'>".$row['repair_name']."</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="requestDivision">Division / Office <span class="required">*</span></label>
                        <select id="requestDivision" name="division_id" required>
                            <option value="">Select division</option>
                            <?php
                                $query = "SELECT division_id, division_name FROM tbl_divisions WHERE is_active = 1 ORDER BY division_name";
                                $result = mysqli_query($con, $query);

                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<option value='".$row['division_id']."'>".$row['division_name']."</option>";
                                }
                            ?>
                        </select>                           
                    </div>

                    <div class="form-group">
                        <label for="requestSection">Section <span class="required">*</span></label>
                        <select id="requestSection" name="section_id" required>
                            <option value="">Select section</option>
                            <?php
                                $query = "SELECT section_id, section_name FROM tbl_sections WHERE is_active = 1 ORDER BY section_name";
                                $result = mysqli_query($con, $query);

                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<option value='".$row['section_id']."'>".$row['section_name']."</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="requestJobLoc">Job Location <span class="required">*</span></label>
                        <input type="text" id="requestJobLoc" name="job_location" placeholder="Building name, room number, or specific area location" required>
                    </div>

                    <div class="form-group" style="grid-column: span 2;">
                        <label for="requestComplaint">Complaint / Issue Description <span class="required">*</span></label>
                        <input type="text" id="requestComplaint" name="complaint" placeholder="Describe the maintenance issue in detail (e.g., 'Air conditioner not cooling', 'Flickering lights', 'Leaking faucet')" required>
                    </div>

                </div>

                <div class="modal-actions" style="padding: 0 24px 24px;">
                    <button type="submit" id="saveBtn" name="save_request">
                        <i class="fas fa-paper-plane"></i> Submit Request
                    </button>
                    <button type="button" class="btn-close" id="closeBtn">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>

        </div>
    </div>


    <!-- View Modal - User Version -->
    <div id="viewModal" class="modal" style="display:none;">
        <div class="modal-content" style="width: 600px; max-width: 90%;">
            <div class="modal-header">
                <span><i class="fas fa-info-circle"></i> Request Details</span>
                <button class="close-btn" onclick="document.getElementById('viewModal').style.display='none'">&times;</button>
            </div>
            
            <div class="view-modal-body">
                <!-- Request Info Section -->
                <div class="detail-section request-info">
                    <h4><i class="fas fa-user"></i> Your Information</h4>
                    <div class="detail-row">
                        <span class="detail-label">Name</span>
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

                <!-- Issue Section -->
                <div class="detail-section issue-info">
                    <h4><i class="fas fa-exclamation-circle"></i> Issue Reported</h4>
                    <div class="detail-row">
                        <span class="detail-label">Repair Type</span>
                        <span class="detail-value warning" id="viewRepairType"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Location</span>
                        <span class="detail-value" id="viewJobLoc"></span>
                    </div>
                    <div class="detail-row" style="flex-direction: column; align-items: flex-start; gap: 8px; margin-top: 8px;">
                        <span class="detail-label">Description</span>
                        <span class="detail-value" id="viewComplaint" style="font-style: italic; color: #92400e; background: white; padding: 12px; border-radius: 6px; width: 100%; margin-top: 4px; text-align: left;"></span>
                    </div>
                </div>

                <!-- Schedule Section -->
                <div class="detail-section schedule-info">
                    <h4><i class="fas fa-calendar-alt"></i> Schedule</h4>
                    <div class="detail-row">
                        <span class="detail-label">Submitted Date</span>
                        <span class="detail-value" id="viewDate"></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Submitted Time</span>
                        <span class="detail-value" id="viewTime"></span>
                    </div>
                </div>

                <!-- Assignment & Technical Details Section -->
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


    <!-- Edit Request Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content grid-modal">
            <div class="modal-header">
                <span><i class="fas fa-edit"></i> Edit Maintenance Request</span>
                <button class="close-btn" onclick="document.getElementById('editModal').style.display='none'">&times;</button>
            </div>

            <form method="POST" action="function.php">
                <input type="hidden" name="id" id="e_id">

                <div class="modal-grid" style="padding: 24px;">

                    <div class="form-group">
                        <label>Type of Repair <span class="required">*</span></label>
                        <select id="e_repair" name="repair_id">
                            <?php
                                $query = "SELECT repair_id, repair_name FROM tbl_repair_types WHERE is_active = 1 ORDER BY repair_name";
                                $result = mysqli_query($con, $query);

                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<option value='".$row['repair_id']."'>".$row['repair_name']."</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Division / Office <span class="required">*</span></label>
                        <select id="e_division" name="division_id">
                            <?php
                                $query = "SELECT division_id, division_name FROM tbl_divisions WHERE is_active = 1 ORDER BY division_name";
                                $result = mysqli_query($con, $query);

                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<option value='".$row['division_id']."'>".$row['division_name']."</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Section <span class="required">*</span></label>
                        <select id="e_section" name="section_id">
                            <?php
                                $query = "SELECT section_id, section_name FROM tbl_sections WHERE is_active = 1 ORDER BY section_name";
                                $result = mysqli_query($con, $query);

                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<option value='".$row['section_id']."'>".$row['section_name']."</option>";
                                }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Job Location <span class="required">*</span></label>
                        <input type="text" id="e_job" name="job_location" required>
                    </div>

                    <div class="form-group">
                        <label>Complaint <span class="required">*</span></label>
                        <input type="text" id="e_complaint" name="complaint" required>
                    </div>

                    <div class="form-group">
                        <label>Status <span style="color: #ef4444;">*</span></label>
                        <select name="status" style="padding: 7px; border-radius: 8px; border: 2px solid #e5e7eb; width: 100%; background: white;">
                            <option value="Ongoing">Ongoing</option>
                            <option value="Done">Done</option>
                        </select>
                    </div>

                </div>

                <div class="modal-actions" style="padding: 0 24px 24px;">
                    <button type="submit" name="update_request">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" class="btn-close" id="editClose">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>

            </form>
        </div>
    </div>



   <script>
    // Declare variables in global scope so they're accessible everywhere
    let searchInput, filterType, filterStatus, rows, noRecordRow, table;

    // Filter function - moved to global scope
    function filterTable() {
        const search = searchInput.value.toLowerCase();
        const type = filterType.value.toLowerCase();
        const status = filterStatus.value.toLowerCase();

        let visibleCount = 0;
        
        // Convert HTMLCollection to Array and filter only data rows (skip header/noRecordRow)
        const dataRows = Array.from(rows).filter(row => {
            return row.id !== "noRecordRow" && row.cells.length > 0 && !row.querySelector('th');
        });

        for (let row of dataRows) {
            const user = row.cells[1]?.innerText.toLowerCase() || "";
            const repair = row.cells[2]?.innerText.toLowerCase() || "";
            const location = row.cells[3]?.innerText.toLowerCase() || "";
            const rowStatus = row.cells[5]?.innerText.toLowerCase().trim() || "";

            let matchSearch = !search || user.includes(search) || repair.includes(search) || location.includes(search);
            let matchType = !type || repair.includes(type);
            let matchStatus = !status || rowStatus.includes(status);

            if (matchSearch && matchType && matchStatus) {
                row.style.display = "";
                visibleCount++;
            } else {
                row.style.display = "none";
            }
        }

        noRecordRow.style.display = (visibleCount === 0) ? "" : "none";
    }

    // Quick filter function - global scope
    function filterByStatus(status, clickedBtn) {
        // Remove active class from all buttons
        document.querySelectorAll('.quick-filter').forEach(btn => btn.classList.remove('active'));
        // Add active class to clicked button
        clickedBtn.classList.add('active');
        
        // Update the dropdown to match quick filter (optional - keeps them in sync)
        filterStatus.value = status;
        
        // Trigger the filter
        filterTable();
    }

    // Show all rows helper - global scope
    function showAllRows() {
        const allRows = document.querySelectorAll('#requestTable tr:not(#noRecordRow)');
        allRows.forEach(row => row.style.display = '');
        noRecordRow.style.display = 'none';
        
        // Reset filters
        if (searchInput) searchInput.value = '';
        if (filterType) filterType.value = '';
        if (filterStatus) filterStatus.value = '';
        
        // Reset quick filter buttons
        document.querySelectorAll('.quick-filter').forEach(btn => btn.classList.remove('active'));
        document.querySelector('.quick-filter')?.classList.add('active');
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize global variables
        searchInput = document.getElementById("searchInput");
        filterType = document.getElementById("filterType");
        filterStatus = document.getElementById("filterStatus");
        table = document.getElementById("requestTable");
        rows = table.getElementsByTagName("tr");
        noRecordRow = document.getElementById("noRecordRow");

        // Add Request Modal
        const addBtn = document.getElementById('addBtn');
        const addModal = document.getElementById('addModal');
        const addClose = document.getElementById('closeBtn');

        addBtn.addEventListener('click', () => {
            addModal.style.display = 'block';
        });

        addClose.addEventListener('click', () => {
            addModal.style.display = 'none';
        });

        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target === addModal) {
                addModal.style.display = 'none';
            }
            if (e.target === document.getElementById('editModal')) {
                document.getElementById('editModal').style.display = 'none';
            }
            if (e.target === document.getElementById('viewModal')) {
                document.getElementById('viewModal').style.display = 'none';
            }
        });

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

                const assigned = viewBtn.dataset.assigned;
                const assignedEl = document.getElementById("viewAssigned");
                if (assigned && assigned.trim() !== '') {
                    assignedEl.textContent = assigned;
                    assignedEl.className = 'detail-value success';
                } else {
                    assignedEl.textContent = 'Not yet assigned';
                    assignedEl.className = 'detail-value warning';
                }

                const indoor = viewBtn.dataset.indoor;
                const outdoor = viewBtn.dataset.outdoor;
                const model = viewBtn.dataset.model;
                
                document.getElementById("viewIndoor").textContent = indoor && indoor.trim() !== '' ? indoor : 'N/A';
                document.getElementById("viewOutdoor").textContent = outdoor && outdoor.trim() !== '' ? outdoor : 'N/A';
                document.getElementById("viewModel").textContent = model && model.trim() !== '' ? model : 'N/A';

                document.getElementById("viewModal").style.display = "flex";
                document.getElementById("viewModal").style.justifyContent = "center";
                document.getElementById("viewModal").style.alignItems = "center";
            }
        });

        // Edit Modal
        document.addEventListener("click", function(e) {
            const editBtn = e.target.closest(".action-btn.edit");
            if (editBtn) {
                document.getElementById('e_id').value = editBtn.dataset.id;
                document.getElementById('e_repair').value = editBtn.dataset.repairid;
                document.getElementById('e_division').value = editBtn.dataset.divisionid;
                document.getElementById('e_section').value = editBtn.dataset.sectionid;  // Add this
                document.getElementById('e_job').value = editBtn.dataset.job;
                document.getElementById('e_complaint').value = editBtn.dataset.complaint;

                document.getElementById('editModal').style.display = 'block';
            }
        });

        // Delete Modal - FIXED: Use event delegation
        document.addEventListener("click", function(e) {
            const deleteBtn = e.target.closest(".action-btn.delete");
            if (deleteBtn) {
                let id = deleteBtn.getAttribute("data-id");
                let row = deleteBtn.closest("tr");

                Swal.fire({
                    title: "Delete Request?",
                    text: "This maintenance request will be permanently deleted!",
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
                                // Re-run filter to update counts and no record message
                                filterTable();
                                Swal.fire({
                                    title: "Deleted!",
                                    text: "Your maintenance request has been removed.",
                                    icon: "success",
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            } else {
                                Swal.fire({
                                    title: "Error!",
                                    text: "Something went wrong while deleting the request.",
                                    icon: "error"
                                });
                            }
                        });
                    }
                });
            }
        });

        // Event listeners for filters
        searchInput.addEventListener("keyup", filterTable);
        filterType.addEventListener("change", filterTable);
        filterStatus.addEventListener("change", function() {
            // When using dropdown, reset quick filter buttons to "All"
            document.querySelectorAll('.quick-filter').forEach(btn => btn.classList.remove('active'));
            const allBtn = Array.from(document.querySelectorAll('.quick-filter')).find(btn => 
                btn.textContent.trim() === 'All Requests'
            );
            if (allBtn) allBtn.classList.add('active');
            
            filterTable();
        });

       // Calendar/Date Filter Functionality - SIMPLIFIED with data attribute
        document.getElementById('calendarFilter').addEventListener('change', function() {
            const selectedDate = this.value; // Format: "2025-04-15"
            
            if (!selectedDate) {
                filterTable(); // Show all if no date selected
                return;
            }
            
            // Get all data rows (excluding noRecordRow)
            const dataRows = document.querySelectorAll('#requestTable tr[data-date]');
            let visibleCount = 0;
            
            dataRows.forEach(function(row) {
                const rowDate = row.getAttribute('data-date'); // Format: "2025-04-15"
                
                if (rowDate === selectedDate) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Show/hide "no records" message
            const noRecordRow = document.getElementById('noRecordRow');
            if (visibleCount === 0) {
                noRecordRow.style.display = '';
                noRecordRow.querySelector('h3').textContent = 'No requests for this date';
            } else {
                noRecordRow.style.display = 'none';
            }
        });
        
        // Initial filter run
        filterTable();
    });
</script>

</body>

</html>