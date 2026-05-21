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

    $show_other_menu = $is_admin || $is_division;

    $main_db_name = 'db_travel';

    // Get user info
    $a = mysqli_query($con, "SELECT f_name, m_name, l_name 
                            FROM {$main_db_name}.tbl_empdetails 
                            WHERE emp_id = '$username'") 
                            or die (mysqli_error($con));
    $aa = mysqli_fetch_array($a, MYSQLI_NUM);
    $fullname = $aa[0] . ' ' . $aa[2];

    // =====================================================
    // GET USER'S DIVISION FROM tbl_division
    // =====================================================
    $divQuery = mysqli_query($con, "SELECT div_name 
                                    FROM {$main_db_name}.tbl_division 
                                    WHERE emp_id = '$username'
                                    LIMIT 1");
    $divData = mysqli_fetch_assoc($divQuery);
    $userDivision = $divData['div_name'] ?? '';

    // =====================================================
    // BUILD FILTER: Filter by vehicle's office assignment
    // =====================================================
    $divisionFilter = "";
    $statsDivisionFilter = "";  // Separate filter for stats query (no ve join)

    if (!$is_admin && $is_division && !empty($userDivision)) {
        // For queries that JOIN vehicles ve: check driver assignment
        $divisionFilter = "AND d.assignment = '$userDivision'";
        
        // For stats query (only has drivers d, no vehicles ve)
        $statsDivisionFilter = "AND d.assignment = '$userDivision'";
    }

    // =====================================================
    // FETCH PENDING REQUESTS (with JOINs to get vehicle and driver details)
    // =====================================================
    $pendingQuery = "SELECT v.*, 
                            ve.vehicle_type, ve.vehicle_name, ve.plate_no, ve.capacity,
                            d.full_name as driver_name, d.assignment as office_assignment
                    FROM vehicle_requests v
                    LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
                    LEFT JOIN drivers d ON v.driver_id = d.id
                    WHERE v.approval = 'Pending' 
                    $divisionFilter
                    ORDER BY v.id DESC";
    $pendingResult = mysqli_query($con, $pendingQuery);
    $pendingRequests = [];
    while ($row = mysqli_fetch_assoc($pendingResult)) {
        $pendingRequests[] = $row;
    }

    // =====================================================
    // FETCH APPROVAL HISTORY (with JOINs)
    // =====================================================
    $historyQuery = "SELECT v.*, 
                            ve.vehicle_type, ve.vehicle_name, ve.plate_no, ve.capacity,
                            d.full_name as driver_name, d.assignment as office_assignment
                    FROM vehicle_requests v
                    LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
                    LEFT JOIN drivers d ON v.driver_id = d.id
                    WHERE v.approval IS NOT NULL 
                    AND v.approval != 'Pending'
                    $divisionFilter
                    ORDER BY v.id DESC";
    $historyResult = mysqli_query($con, $historyQuery);
    $historyRequests = [];
    while ($row = mysqli_fetch_assoc($historyResult)) {
        $historyRequests[] = $row;
    }

    // =====================================================
    // CALCULATE STATISTICS (with JOIN to drivers)
    // =====================================================
    $statsQuery = "SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN v.approval = 'Pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN v.approval = 'Approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN v.approval = 'Rejected' THEN 1 ELSE 0 END) as rejected_count,
        SUM(CASE WHEN v.departure_date = CURDATE() AND v.approval = 'Approved' THEN 1 ELSE 0 END) as today_approved
    FROM vehicle_requests v
    LEFT JOIN drivers d ON v.driver_id = d.id
    WHERE 1=1 $divisionFilter";
    $statsResult = mysqli_query($con, $statsQuery);
    $stats = mysqli_fetch_assoc($statsResult);
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/svg+xml" href="/vite.svg" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include "assets/css/style.php"?>

    <title>DENR9 IIS - Division Approval</title>

    <style>
        /* ============================================
                DIVISION OFFICE APPROVAL DASHBOARD
                Matching User End Design System
                ============================================ */

        /* Statistics Dashboard */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            border-left: 4px solid;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .stat-card.total {
            border-left-color: #4a9dae;
        }

        .stat-card.pending {
            border-left-color: #f59e0b;
        }

        .stat-card.approved {
            border-left-color: #10b981;
        }

        .stat-card.rejected {
            border-left-color: #ef4444;
        }

        .stat-card.today {
            border-left-color: #2c7080;
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .stat-card.total .stat-icon {
            background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%);
        }

        .stat-card.pending .stat-icon {
            background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
        }

        .stat-card.approved .stat-icon {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
        }

        .stat-card.rejected .stat-icon {
            background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
        }

        .stat-card.today .stat-icon {
            background: linear-gradient(135deg, #2c7080 0%, #4a9dae 100%);
        }

        .stat-label {
            font-size: 11px;
            color: #6b7280;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #1f2937;
            line-height: 1;
            margin-top: 4px;
        }

        /* Section Header */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e5e7eb;
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #4a9dae;
        }

        /* Pending Requests Cards */
        .pending-section {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }

        .pending-section h3 {
            margin: 0 0 20px 0;
            color: #1f2937;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Pending Requests Cards - FIXED VERSION */
        .request-cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 16px;
        }

        .request-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
            position: relative;
            border-left: 4px solid #f59e0b;
            /* Orange for pending */
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .request-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
            border-color: #fbbf24;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .officer-name {
            font-size: 16px;
            font-weight: 700;
            color: #1f2937;
            display: block;
            margin-bottom: 4px;
        }

        .vehicle-info {
            font-size: 12px;
            color: #4a9dae;
            font-weight: 600;
        }

        .card-details {
            display: grid;
            gap: 8px;
            margin-bottom: 16px;
            font-size: 13px;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
        }

        .detail-label {
            color: #6b7280;
            font-weight: 500;
        }

        .detail-value {
            color: #374151;
            font-weight: 600;
            text-align: right;
        }

        .card-actions {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            flex: 1;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .action-btn.view {
            background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(74, 157, 174, 0.3);
        }

        .action-btn.view:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(74, 157, 174, 0.4);
        }

        .action-btn.approve {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }

        .action-btn.approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        }

        .action-btn.reject {
            background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
        }

        .action-btn.reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 48px;
            color: #cbd5e1;
            margin-bottom: 16px;
            display: block;
        }

        /* Approval History Table */
        .history-section {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .history-section h3 {
            margin: 0 0 20px 0;
            color: #1f2937;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #cbd5e1;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            color: #374151;
        }

        tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .status-badge.approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease-out;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #2c7080 0%, #4a9dae 100%);
            color: white;
            padding: 20px;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .close {
            background: none;
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
            line-height: 1;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
        }

        .close:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .modal-body {
            padding: 24px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-row .label {
            font-weight: 600;
            color: #6b7280;
            font-size: 13px;
            text-transform: uppercase;
        }

        .detail-row .value {
            color: #1f2937;
            font-weight: 600;
            font-size: 14px;
            text-align: right;
            max-width: 60%;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            padding: 20px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            border-radius: 0 0 16px 16px;
        }

        .modal-actions form {
            display: flex;
            gap: 12px;
            width: 100%;
        }

        /* Welcome Section Enhancement */
        .welcome-section {
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .welcome-text {
            position: relative;
            z-index: 1;
        }

        /* Animation */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card {
            animation: slideIn 0.4s ease-out;
        }

        .stat-card:nth-child(1) {
            animation-delay: 0.1s;
        }

        .stat-card:nth-child(2) {
            animation-delay: 0.2s;
        }

        .stat-card:nth-child(3) {
            animation-delay: 0.3s;
        }

        .stat-card:nth-child(4) {
            animation-delay: 0.4s;
        }

        .stat-card:nth-child(5) {
            animation-delay: 0.5s;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .request-cards-container {
                grid-template-columns: 1fr;
            }

            .card-actions {
                flex-direction: column;
            }

            .action-btn {
                width: 100%;
            }
        }
    </style>


</head>

<body>

    <?php include "assets/layout/header.php"?>

    <!-- Welcome -->
    <section class="welcome-section">
        <div class="container">
            <h1 class="welcome-text">Welcome! <?php echo htmlspecialchars($fullname); ?></h1>
            <p style="color: rgba(255,255,255,0.8); font-size: 14px; margin-top: 5px;">
                Division Office
                • <?php echo date('F d, Y'); ?>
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
                <h1>Government Transport Scheduler</h1>
                <?php include "assets/layout/sidebar.php"?>
                

            <div class="page-wrapper" style="flex: 1; max-width: 1200px;">

                <!-- Statistics Dashboard -->
                <div class="stats-container">
                    <div class="stat-card total">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Total Requests</div>
                                <div class="stat-value"><?php echo $stats['total_requests'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-car"></i></div>
                        </div>
                    </div>
                    <div class="stat-card pending">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Pending Review</div>
                                <div class="stat-value"><?php echo $stats['pending_count'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-clock"></i></div>
                        </div>
                    </div>
                    <div class="stat-card approved">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Approved</div>
                                <div class="stat-value"><?php echo $stats['approved_count'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        </div>
                    </div>
                    <div class="stat-card rejected">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Rejected</div>
                                <div class="stat-value"><?php echo $stats['rejected_count'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                        </div>
                    </div>
                    <div class="stat-card today">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Today's Approved</div>
                                <div class="stat-value"><?php echo $stats['today_approved'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Pending Requests Section -->
                <div class="pending-section">
                    <h3><i class="fas fa-clipboard-list"></i> Pending Vehicle Requests</h3>

                    <?php if (!empty($pendingRequests)): ?>
                    <div class="request-cards-container">
                        <?php foreach ($pendingRequests as $row): ?>
                        <div class="request-card">
                            <div class="card-header">
                                <span class="officer-name"><?php echo $row['requesting_officer']; ?></span>
                                <span class="vehicle-info"><i class="fas fa-car"></i>
                                <?php echo $row['vehicle_name']; ?> (<?php echo $row['plate_no']; ?>)</span>
                            </div>

                            <div class="card-details">
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-building"></i> Office</span>
                                    <span class="detail-value"><?php echo $row['office_assignment']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-user"></i> Driver</span>
                                    <span class="detail-value"><?php echo $row['driver_name']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-calendar"></i> Date</span>
                                    <span
                                        class="detail-value"><?php echo date("M d", strtotime($row['departure_date'])); ?>
                                        - <?php echo date("M d", strtotime($row['return_date'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label"><i class="fas fa-clock"></i> Time</span>
                                    <span
                                        class="detail-value"><?php echo date("h:i A", strtotime($row['start_time'])); ?>
                                        - <?php echo date("h:i A", strtotime($row['end_time'])); ?></span>
                                </div>
                            </div>

                            <div class="card-actions">
                                <button type="button" class="action-btn view"
                                    onclick="openModal(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <form method="POST" action="function.php" style="display: flex; gap: 8px; flex: 1;">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="approve" class="action-btn approve">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button type="submit" name="reject" class="action-btn reject">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Modal for full details -->
                        <div id="modal-<?php echo $row['id']; ?>" class="modal">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h3><i class="fas fa-info-circle"></i> Request Details</h3>
                                </div>

                                <div class="modal-body">
                                    <div class="detail-row">
                                        <span class="label">Requesting Officer</span>
                                        <span class="value"><?php echo $row['requesting_officer']; ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Office Assignment</span>
                                        <span class="value"><?php echo $row['office_assignment']; ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Vehicle</span>
                                        <span class="value"><?php echo $row['vehicle_name']; ?> (<?php echo $row['plate_no']; ?>)</span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Driver</span>
                                        <span class="value"><?php echo $row['driver_name']; ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Travel Date</span>
                                        <span
                                            class="value"><?php echo date("F d, Y", strtotime($row['departure_date'])); ?>
                                            - <?php echo date("F d, Y", strtotime($row['return_date'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Time</span>
                                        <span class="value"><?php echo date("h:i A", strtotime($row['start_time'])); ?>
                                            - <?php echo date("h:i A", strtotime($row['end_time'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Destination</span>
                                        <span class="value"><?php echo $row['destination']; ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Purpose</span>
                                        <span class="value"><?php echo $row['purpose']; ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="label">Passengers</span>
                                        <span class="value"><?php echo nl2br($row['passengers']); ?></span>
                                    </div>
                                </div>

                                <div class="modal-actions">
                                    <form method="POST" action="function.php" style="width: 100%;">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button type="button" class="action-btn view"
                                            onclick="closeModal(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-times"></i> Close
                                        </button>
                                        <button type="submit" name="approve" class="action-btn approve">
                                            <i class="fas fa-check"></i> Approve Request
                                        </button>
                                        <button type="submit" name="reject" class="action-btn reject">
                                            <i class="fas fa-times"></i> Reject Request
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No pending requests at this time.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Approval History Section -->
                <div class="history-section">
                    <h3><i class="fas fa-history"></i> Approval History</h3>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Requesting Officer</th>
                                    <th>Vehicle</th>
                                    <th>Driver</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $count = 1;
                                if (!empty($historyRequests)):
                                    foreach ($historyRequests as $row):
                                        $statusClass = ($row['approval'] == 'Approved') ? 'approved' : 'rejected';
                                        $statusIcon = ($row['approval'] == 'Approved') ? 'fa-check' : 'fa-times';
                                ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo $row['requesting_officer']; ?></div>
                                        <div style="font-size: 11px; color: #6b7280;"><?php echo $row['office_assignment']; ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo $row['vehicle_name']; ?></div>
                                        <div style="font-size: 11px; color: #6b7280;"><?php echo $row['plate_no']; ?></div>
                                        </div>
                                    </td>
                                    <td><?php echo $row['driver_name']; ?></td>
                                    <td>
                                        <?php echo date("M d", strtotime($row['departure_date'])); ?> -
                                        <?php echo date("M d, Y", strtotime($row['return_date'])); ?>
                                    </td>
                                    <td>
                                        <?php echo date("h:i A", strtotime($row['start_time'])); ?> -
                                        <?php echo date("h:i A", strtotime($row['end_time'])); ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <i class="fas <?php echo $statusIcon; ?>"></i>
                                            <?php echo $row['approval']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php 
                                    endforeach;
                                else:
                                ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 24px; color: #6b7280;">
                                        <i class="fas fa-inbox"
                                            style="font-size: 24px; display: block; margin-bottom: 8px;"></i>
                                        No history found.
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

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

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <script>
    function openModal(id) {
        const modal = document.getElementById('modal-' + id);
        modal.classList.add('active');
    }

    function closeModal(id) {
        const modal = document.getElementById('modal-' + id);
        modal.classList.remove('active');
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('active');
        }
    }
    </script>

</body>

</html>