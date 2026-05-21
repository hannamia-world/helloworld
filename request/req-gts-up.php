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

    $main_db_name = 'db_travel';

    $a = mysqli_query($con, "SELECT f_name, m_name, l_name 
                            FROM {$main_db_name}.tbl_empdetails 
                            WHERE emp_id = '$username'") 
                            or die (mysqli_error($con));
    $aa = mysqli_fetch_array($a, MYSQLI_NUM);
    $fullname = $aa[0] . ' ' . $aa[2];

    // Calculate statistics for admin dashboard
    $statsQuery = "SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN approval = 'Pending' THEN 1 ELSE 0 END) as pending_division,
        SUM(CASE WHEN approval = 'Approved' AND admin_approval IS NULL THEN 1 ELSE 0 END) as awaiting_admin,
        SUM(CASE WHEN admin_approval = 'Approved' THEN 1 ELSE 0 END) as fully_approved,
        SUM(CASE WHEN admin_approval = 'Rejected' THEN 1 ELSE 0 END) as admin_rejected,
        SUM(CASE WHEN departure_date = CURDATE() AND admin_approval = 'Approved' THEN 1 ELSE 0 END) as today_travels
    FROM vehicle_requests";
    $statsResult = mysqli_query($con, $statsQuery);
    $stats = mysqli_fetch_assoc($statsResult);

    // Get division-approved requests awaiting admin approval - WITH JOINS
    $pendingQuery = "SELECT v.*, 
        ve.vehicle_name as vehicleSelect, ve.plate_no, ve.capacity,
        d.full_name as driverSelect, d.assignment as officeAssignment
    FROM vehicle_requests v
    LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
    LEFT JOIN drivers d ON v.driver_id = d.id
    WHERE v.approval = 'Approved' AND (v.admin_approval IS NULL OR v.admin_approval = '')
    ORDER BY v.id DESC";
    $pendingResult = mysqli_query($con, $pendingQuery);
    $pendingRequests = [];
    while ($row = mysqli_fetch_assoc($pendingResult)) {
        $pendingRequests[] = $row;
    }

    // Get fully processed requests for history - WITH JOINS
    $historyQuery = "SELECT v.*, 
        ve.vehicle_name as vehicleSelect, ve.plate_no, ve.capacity,
        d.full_name as driverSelect, d.assignment as officeAssignment
    FROM vehicle_requests v
    LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
    LEFT JOIN drivers d ON v.driver_id = d.id
    WHERE v.admin_approval IS NOT NULL AND v.admin_approval != ''
    ORDER BY v.id DESC";
    $historyResult = mysqli_query($con, $historyQuery);
    $historyRequests = [];
    while ($row = mysqli_fetch_assoc($historyResult)) {
        $historyRequests[] = $row;
    }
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

    <title>DENR9 IIS - Admin Vehicle Approval</title>

    <style>
        /* ============================================
        ADMIN VEHICLE APPROVAL DASHBOARD
        Enhanced Design System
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

        .stat-card.awaiting {
            border-left-color: #3b82f6;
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

        .stat-card.awaiting .stat-icon {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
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

        /* Approval Queue Section */
        .approval-queue {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }

        .approval-queue h3 {
            margin: 0 0 20px 0;
            color: #1f2937;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .queue-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 16px;
        }

        .queue-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            border-left: 4px solid #3b82f6;
        }

        .queue-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
        }

        .queue-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .requestor-info h4 {
            margin: 0 0 4px 0;
            color: #1f2937;
            font-size: 16px;
        }

        .requestor-info span {
            font-size: 12px;
            color: #6b7280;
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

        .status-badge.division-approved {
            background: #dbeafe;
            color: #1e40af;
        }

        .queue-details {
            display: grid;
            gap: 8px;
            margin-bottom: 16px;
            font-size: 13px;
        }

        .detail-row {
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

        .queue-actions {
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

        .action-btn.review {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }

        .action-btn.review:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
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

        .action-btn.trip-ticket {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
            white-space: nowrap;        /* Prevents text wrapping */
            padding: 8px 14px;          /* Slightly more padding */
            min-width: max-content;     /* Forces width to fit content */
            flex-shrink: 0;             /* Prevents flexbox from shrinking it */
        }

        .action-btn.trip-ticket:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }

        .action-btn.trip-ticket i {
            font-size: 12px;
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

        .status-badge.fully-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.admin-rejected {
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
            overflow-y: auto;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background-color: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease-out;
            max-width: 900px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            margin: 20px auto;
        }

        .modal-content.wide {
            max-width: 1000px;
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

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }

        .detail-item {
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
            border-left: 3px solid #4a9dae;
        }

        .detail-item.full-width {
            grid-column: 1 / -1;
        }

        .detail-item label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
            display: block;
            margin-bottom: 4px;
        }

        .detail-item p {
            margin: 0;
            font-size: 14px;
            color: #1f2937;
            font-weight: 600;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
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

        .stat-card:nth-child(6) {
            animation-delay: 0.6s;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .queue-cards {
                grid-template-columns: 1fr;
            }

            .details-grid {
                grid-template-columns: 1fr;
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
                Administrative Officer • <?php echo date('F d, Y'); ?>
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
                                <div class="stat-label">Pending Division</div>
                                <div class="stat-value"><?php echo $stats['pending_division'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-clock"></i></div>
                        </div>
                    </div>
                    <div class="stat-card awaiting">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Awaiting Admin</div>
                                <div class="stat-value"><?php echo $stats['awaiting_admin'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-user-shield"></i></div>
                        </div>
                    </div>
                    <div class="stat-card approved">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Fully Approved</div>
                                <div class="stat-value"><?php echo $stats['fully_approved'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        </div>
                    </div>
                    <div class="stat-card rejected">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Rejected</div>
                                <div class="stat-value"><?php echo $stats['admin_rejected'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                        </div>
                    </div>
                    <div class="stat-card today">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Today's Travels</div>
                                <div class="stat-value"><?php echo $stats['today_travels'] ?? 0; ?></div>
                            </div>
                            <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Approval Queue Section -->
                <div class="approval-queue">
                    <h3><i class="fas fa-clipboard-check"></i> Division Approved - Awaiting Final Admin Approval</h3>

                    <?php if (!empty($pendingRequests)): ?>
                    <div class="queue-cards">
                        <?php foreach ($pendingRequests as $row): ?>
                        <div class="queue-card">
                            <div class="queue-card-header">
                                <div class="requestor-info">
                                    <h4><?php echo htmlspecialchars($row['requesting_officer'] ?? 'Unknown'); ?></h4>
                                    <span><i class="fas fa-building"></i> <?php echo htmlspecialchars($row['officeAssignment'] ?? 'N/A'); ?></span>
                                </div>
                                <span class="status-badge division-approved">
                                    <i class="fas fa-check"></i> Division Approved
                                </span>
                            </div>

                            <div class="queue-details">
                                <div class="detail-row">
                                    <span class="detail-label">Vehicle:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($row['vehicleSelect'] ?? 'Unknown'); ?>
                                        (<?php echo htmlspecialchars($row['plate_no'] ?? 'N/A'); ?>)</span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Driver:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($row['driverSelect'] ?? 'Not Assigned'); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Destination:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($row['destination'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Travel Date:</span>
                                    <span
                                        class="detail-value"><?php echo date("M d", strtotime($row['departure_date'] ?? 'now')); ?>
                                        - <?php echo date("M d, Y", strtotime($row['return_date'] ?? 'now')); ?></span>
                                </div>
                            </div>

                            <div class="queue-actions">
                                <button class="action-btn view" onclick="openReviewModal(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                                <button class="action-btn review openModal" data-id="<?php echo $row['id']; ?>">
                                    <i class="fas fa-gavel"></i> Final Review
                                </button>
                            </div>
                        </div>

                        <!-- Individual Review Modal -->
                        <div id="reviewModal-<?php echo $row['id']; ?>" class="modal">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h3><i class="fas fa-info-circle"></i> Request Details -
                                        <?php echo htmlspecialchars($row['requesting_officer'] ?? 'Unknown'); ?></h3>
                                    <button class="close" onclick="closeReviewModal(<?php echo $row['id']; ?>)">&times;</button>
                                </div>
                                <div class="modal-body">
                                    <div class="details-grid">
                                        <div class="detail-item">
                                            <label>Requesting Officer</label>
                                            <p><?php echo htmlspecialchars($row['requesting_officer'] ?? 'Unknown'); ?></p>
                                        </div>
                                        <div class="detail-item">
                                            <label>Office Assignment</label>
                                            <p><?php echo htmlspecialchars($row['officeAssignment'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div class="detail-item">
                                            <label>Vehicle</label>
                                            <p><?php echo htmlspecialchars($row['vehicleSelect'] ?? 'Unknown'); ?></p>
                                        </div>
                                        <div class="detail-item">
                                            <label>Plate Number</label>
                                            <p><?php echo htmlspecialchars($row['plate_no'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div class="detail-item">
                                            <label>Driver</label>
                                            <p><?php echo htmlspecialchars($row['driverSelect'] ?? 'Not Assigned'); ?></p>
                                        </div>
                                        <div class="detail-item">
                                            <label>Capacity</label>
                                            <p><?php echo htmlspecialchars($row['capacity'] ?? '0'); ?> passengers</p>
                                        </div>
                                        <div class="detail-item">
                                            <label>Departure</label>
                                            <p><?php echo date("M d, Y h:i A", strtotime(($row['departure_date'] ?? 'today').' '.($row['start_time'] ?? '00:00:00'))); ?>
                                            </p>
                                        </div>
                                        <div class="detail-item">
                                            <label>Return</label>
                                            <p><?php echo date("M d, Y h:i A", strtotime(($row['return_date'] ?? 'today').' '.($row['end_time'] ?? '00:00:00'))); ?>
                                            </p>
                                        </div>
                                        <div class="detail-item full-width">
                                            <label>Destination</label>
                                            <p><?php echo htmlspecialchars($row['destination'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div class="detail-item full-width">
                                            <label>Purpose</label>
                                            <p><?php echo htmlspecialchars($row['purpose'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div class="detail-item full-width">
                                            <label>Passengers</label>
                                            <p><?php echo nl2br(htmlspecialchars($row['passengers'] ?? 'None')); ?></p>
                                        </div>
                                    </div>
                                    <div class="modal-actions">
                                        <button class="action-btn view"
                                            onclick="closeReviewModal(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-times"></i> Close
                                        </button>
                                        <button class="action-btn review openModal" data-id="<?php echo $row['id']; ?>"
                                            onclick="closeReviewModal(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-gavel"></i> Proceed to Final Review
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <p>No pending requests awaiting admin approval.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Approval History Section -->
                <div class="history-section">
                    <h3><i class="fas fa-history"></i> Admin Approval History</h3>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Requesting Officer</th>
                                    <th>Vehicle</th>
                                    <th>Destination</th>
                                    <th>Travel Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $count = 1;
                                if (!empty($historyRequests)):
                                    foreach ($historyRequests as $row):
                                        $statusClass = ($row['admin_approval'] == 'Approved') ? 'fully-approved' : 'admin-rejected';
                                        $statusText = ($row['admin_approval'] == 'Approved') ? 'Fully Approved' : 'Rejected';
                                        $statusIcon = ($row['admin_approval'] == 'Approved') ? 'fa-check' : 'fa-times';
                                ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($row['requesting_officer'] ?? 'Unknown'); ?></div>
                                        <div style="font-size: 11px; color: #6b7280;">
                                            <?php echo htmlspecialchars($row['officeAssignment'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($row['vehicleSelect'] ?? 'Unknown'); ?></div>
                                        <div style="font-size: 11px; color: #6b7280;"><?php echo htmlspecialchars($row['plate_no'] ?? 'N/A'); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['destination'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php echo date("M d", strtotime($row['departure_date'] ?? 'now')); ?> -
                                        <?php echo date("M d, Y", strtotime($row['return_date'] ?? 'now')); ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <i class="fas <?php echo $statusIcon; ?>"></i> <?php echo $statusText; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['admin_approval'] == 'Approved'): ?>
                                            <a href="trip-ticket.php?id=<?php echo $row['id']; ?>" target="_blank" class="action-btn trip-ticket">
                                                <i class="fas fa-file-pdf"></i> Trip Ticket
                                            </a>
                                        <?php elseif ($row['admin_approval'] == 'Rejected'): ?>
                                            <span style="color: #ef4444; font-size: 12px;"><i class="fas fa-times-circle"></i> Rejected</span>
                                        <?php else: ?>
                                            <span style="color: #6b7280; font-size: 12px;">Pending</span>
                                        <?php endif; ?>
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
                                        No admin approval history found.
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

    <!-- ADMIN FINAL APPROVAL MODAL - APPROVE/REJECT ONLY -->
    <div id="approvalModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-gavel"></i> Final Admin Review</h3>
                <button class="close" onclick="closeApprovalModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" action="function.php" id="approvalForm">
                    <input type="hidden" name="id" id="modalRequestId">

                    <!-- Request Summary (Read Only) -->
                    <div style="background: #f8fafc; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                        <h4 style="margin: 0 0 16px 0; color: #1f2937;"><i class="fas fa-info-circle"></i> Request
                            Summary</h4>
                        <div class="details-grid" style="margin-bottom: 0;">
                            <div class="detail-item">
                                <label>Requesting Officer</label>
                                <p id="summaryRequestor">-</p>
                            </div>
                            <div class="detail-item">
                                <label>Office</label>
                                <p id="summaryOffice">-</p>
                            </div>
                            <div class="detail-item">
                                <label>Vehicle</label>
                                <p id="summaryVehicle">-</p>
                            </div>
                            <div class="detail-item">
                                <label>Driver</label>
                                <p id="summaryDriver">-</p>
                            </div>
                            <div class="detail-item full-width">
                                <label>Destination & Purpose</label>
                                <p id="summaryPurpose">-</p>
                            </div>
                            <div class="detail-item">
                                <label>Travel Dates</label>
                                <p id="summaryDates">-</p>
                            </div>
                            <div class="detail-item">
                                <label>Division Approval</label>
                                <p style="color: #3b82f6;"><i class="fas fa-check-circle"></i> Approved</p>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Decision -->
                    <div
                        style="padding: 20px; background: #f8fafc; border-radius: 12px; border-left: 4px solid #3b82f6; margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 12px; font-weight: 700; color: #1f2937;">
                            <i class="fas fa-gavel"></i> Administrative Decision:
                        </label>
                        <select name="admin_approval" id="approvalSelect" required
                            style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 14px; margin-bottom: 12px;">
                            <option value="">Select Decision</option>
                            <option value="Approved">✅ Approve Request</option>
                            <option value="Rejected">❌ Reject Request</option>
                        </select>

                        <div id="rejectionReasonField" style="display:none;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1f2937;">
                                <i class="fas fa-comment-alt"></i> Reason for Rejection <span
                                    style="color: #ef4444;">*</span>
                            </label>
                            <textarea name="rejection_reason" rows="3"
                                style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 14px;"
                                placeholder="Please provide reason for rejection..."></textarea>
                        </div>
                    </div>

                    <div style="padding: 12px; background: #dbeafe; border-radius: 8px; margin-bottom: 20px;">
                        <p style="margin: 0; font-size: 13px; color: #1e40af;">
                            <i class="fas fa-info-circle"></i> Upon approval, an attached pdf file of the trip ticket ready to print.
                        </p>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="action-btn reject" onclick="closeApprovalModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" name="updateAdminApproval" class="action-btn approve">
                            <i class="fas fa-check"></i> Submit Decision
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>



    

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <script>
        // Store all requests data for modal population
        const pendingRequestsData = <?php echo json_encode($pendingRequests); ?>;
        const historyRequestsData = <?php echo json_encode($historyRequests); ?>;


        // ==========================================
        // INDIVIDUAL REVIEW MODALS (View Details)
        // ==========================================
        function openReviewModal(id) {
            const modal = document.getElementById('reviewModal-' + id);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeReviewModal(id) {
            const modal = document.getElementById('reviewModal-' + id);
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        }

        // ==========================================
        // ADMIN APPROVAL MODAL
        // ==========================================
        const approvalModal = document.getElementById("approvalModal");
        const approvalSelect = document.getElementById("approvalSelect");
        const rejectionReasonField = document.getElementById("rejectionReasonField");

        // OPEN ADMIN APPROVAL MODAL
        function openApprovalModal(requestId) {
            const request = pendingRequestsData.find(r => r.id == requestId);

            if (!request) {
                console.error('Request not found or not pending:', requestId);
                alert('Request not found or already processed');
                return;
            }

            document.getElementById('summaryRequestor').textContent = request.requesting_officer || '-';
            document.getElementById('summaryOffice').textContent = request.officeAssignment || '-';
            document.getElementById('summaryVehicle').textContent = (request.vehicleSelect || '-') + ' (' + (request.plate_no || '-') + ')';
            document.getElementById('summaryDriver').textContent = request.driverSelect || '-';
            document.getElementById('summaryPurpose').textContent = (request.destination || '-') + ' - ' + (request.purpose || '-');
            document.getElementById('summaryDates').textContent = formatDateTime(request.departure_date, request.start_time) + ' to ' + formatDateTime(request.return_date, request.end_time);

            document.getElementById('modalRequestId').value = requestId;
            document.getElementById('approvalSelect').value = '';
            rejectionReasonField.style.display = 'none';

            approvalModal.classList.add("active");
            document.body.style.overflow = 'hidden';
        }

        // CLOSE ADMIN APPROVAL MODAL
        function closeApprovalModal() {
            approvalModal.classList.remove("active");
            document.getElementById("approvalForm").reset();
            rejectionReasonField.style.display = "none";
            document.body.style.overflow = 'auto';
        }

        // Helper function to format date and time
        function formatDateTime(date, time) {
            if (!date) return '-';
            const timeStr = time || '00:00:00';
            const dateObj = new Date(date + ' ' + timeStr);
            if (isNaN(dateObj.getTime())) return date + (time ? ' ' + time : '');

            return dateObj.toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric'
                }) + ' ' +
                dateObj.toLocaleTimeString('en-US', {
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                });
        }

        // SHOW REJECTION REASON FIELD IF REJECTED
        if (approvalSelect) {
            approvalSelect.addEventListener("change", function() {
                if (this.value === "Rejected") {
                    rejectionReasonField.style.display = "block";
                    const textarea = rejectionReasonField.querySelector('textarea');
                    if (textarea) textarea.setAttribute('required', 'required');
                } else {
                    rejectionReasonField.style.display = "none";
                    const textarea = rejectionReasonField.querySelector('textarea');
                    if (textarea) textarea.removeAttribute('required');
                }
            });
        }

        // Attach click handlers to all openModal buttons
        function attachModalListeners() {
            document.querySelectorAll(".openModal").forEach(btn => {
                btn.removeEventListener("click", handleOpenModal);
                btn.addEventListener("click", handleOpenModal);
            });
        }

        function handleOpenModal(e) {
            e.preventDefault();
            e.stopPropagation();
            const requestId = this.getAttribute("data-id");
            if (requestId) {
                openApprovalModal(requestId);
            }
        }

        attachModalListeners();

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        }

        // Re-attach listeners when DOM changes
        const observer = new MutationObserver(function(mutations) {
            attachModalListeners();
        });
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    </script>
</body>

</html>