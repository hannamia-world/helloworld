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

    // ============================================
    // ACCESS CONTROL - USING tbl_request_users
    // ============================================

    include 'connection.php';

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
        $admin_types = ['AsecFO', 'UsecFO', 'Admin', 'admin', 'S. Admin'];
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

    // Calculate statistics for user dashboard
    $statsQuery = "SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN approval = 'Pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN approval = 'Approved' AND admin_approval IS NULL THEN 1 ELSE 0 END) as division_approved_count,
        SUM(CASE WHEN admin_approval = 'Approved' THEN 1 ELSE 0 END) as admin_approved_count,
        SUM(CASE WHEN approval = 'Rejected' OR admin_approval = 'Rejected' THEN 1 ELSE 0 END) as rejected_count,
        SUM(CASE WHEN departure_date = CURDATE() THEN 1 ELSE 0 END) as today_travels,
        MAX(CASE 
            WHEN admin_approval = 'Approved' THEN 4
            WHEN approval = 'Approved' AND admin_approval IS NULL THEN 3
            WHEN approval = 'Pending' THEN 2
            WHEN approval = 'Rejected' OR admin_approval = 'Rejected' THEN 0
            ELSE 1
        END) as current_step
    FROM vehicle_requests 
    WHERE requesting_officer = '$fullname'";
    $statsResult = mysqli_query($con, $statsQuery);
    $stats = mysqli_fetch_assoc($statsResult);

    // Determine current step in approval process
    $currentStep = $stats['current_step'] ?? 1;
    if ($stats['total_requests'] == 0) {
        $currentStep = 1;
    }

    // Fetch vehicles
    $vehicles_query = mysqli_query($con, "SELECT id, vehicle_type, vehicle_name, plate_no, capacity 
                                        FROM vehicles 
                                        WHERE status = 'Active' 
                                        ORDER BY vehicle_name");

    // Fetch drivers with vehicle info
    $drivers_query = mysqli_query($con, "SELECT d.id, d.full_name, d.assignment, d.vehicle_id,
                                                v.plate_no, v.capacity
                                        FROM drivers d
                                        LEFT JOIN vehicles v ON d.vehicle_id = v.id
                                        WHERE d.status = 'Active'
                                        ORDER BY d.full_name");
    $drivers_array = [];
    while($driver = mysqli_fetch_assoc($drivers_query)) {
        $drivers_array[] = $driver;
    }
    mysqli_data_seek($drivers_query, 0);

    // ============================================
    // CALENDAR AVAILABILITY QUERY - Vehicle/Driver Status
    // ============================================
    $calendarQuery = "SELECT v.*, 
        v.requesting_officer,
        ve.vehicle_name as vehicleSelect, ve.plate_no, ve.capacity, ve.status as vehicle_status,
        d.full_name as driverSelect, d.assignment as officeAssignment, d.status as driver_status,
        CASE 
            WHEN ve.status != 'Active' OR d.status != 'Active' THEN 'Unavailable'
            WHEN v.approval = 'Pending' THEN 'Waiting for Approval'
            WHEN v.approval = 'Approved' AND v.admin_approval IS NULL THEN 'Division Approved'
            WHEN v.admin_approval = 'Approved' AND CURDATE() < v.departure_date THEN 'Fully Approved'
            WHEN v.admin_approval = 'Approved' AND CURDATE() BETWEEN v.departure_date AND v.return_date THEN 'In Use'
            WHEN v.admin_approval = 'Approved' AND CURDATE() > v.return_date THEN 'Completed'
            ELSE 'Available'
        END as display_status
    FROM vehicle_requests v
    LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
    LEFT JOIN drivers d ON v.driver_id = d.id
    WHERE v.approval != 'Rejected' 
    AND (v.admin_approval IS NULL OR v.admin_approval != 'Rejected')
    ORDER BY v.departure_date DESC";

    $calendarResult = mysqli_query($con, $calendarQuery);
    $calendarBookings = [];
    if($calendarResult) {
        while($row = mysqli_fetch_assoc($calendarResult)) {
            $calendarBookings[] = $row;
        }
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

            <title>DENR9 IIS - Government Transport Scheduler</title>

            <style>
                /* [Keep all your existing CSS styles here] */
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
                .stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12); }
                .stat-card.total { border-left-color: #4a9dae; }
                .stat-card.pending { border-left-color: #f59e0b; }
                .stat-card.division-approved { border-left-color: #3b82f6; }
                .stat-card.admin-approved { border-left-color: #10b981; }
                .stat-card.rejected { border-left-color: #ef4444; }
                .stat-card.today { border-left-color: #2c7080; }
                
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
                .stat-card.total .stat-icon { background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%); }
                .stat-card.pending .stat-icon { background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); }
                .stat-card.division-approved .stat-icon { background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%); }
                .stat-card.admin-approved .stat-icon { background: linear-gradient(135deg, #10b981 0%, #34d399 100%); }
                .stat-card.rejected .stat-icon { background: linear-gradient(135deg, #ef4444 0%, #f87171 100%); }
                .stat-card.today .stat-icon { background: linear-gradient(135deg, #2c7080 0%, #4a9dae 100%); }
                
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

                /* Status Flow */
                .status-flow {
                    background: white;
                    border-radius: 12px;
                    padding: 20px;
                    margin-bottom: 24px;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                }
                .status-flow h4 {
                    margin: 0 0 16px 0;
                    color: #1f2937;
                    font-size: 14px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                .flow-steps {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    position: relative;
                }
                .flow-step {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 8px;
                    position: relative;
                    z-index: 1;
                }
                .flow-step .step-icon {
                    width: 48px;
                    height: 48px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 20px;
                    background: #e5e7eb;
                    color: #9ca3af;
                    border: 3px solid #e5e7eb;
                    transition: all 0.3s;
                }
                .flow-step.active .step-icon {
                    background: #dbeafe;
                    color: #3b82f6;
                    border-color: #3b82f6;
                }
                .flow-step.completed .step-icon {
                    background: #d1fae5;
                    color: #10b981;
                    border-color: #10b981;
                }
                .flow-step.rejected .step-icon {
                    background: #fee2e2;
                    color: #ef4444;
                    border-color: #ef4444;
                    animation: pulse 2s infinite;
                }
                @keyframes pulse {
                    0%, 100% { transform: scale(1); }
                    50% { transform: scale(1.05); }
                }
                .flow-line {
                    position: absolute;
                    top: 24px;
                    left: 10%;
                    right: 10%;
                    height: 3px;
                    background: #e5e7eb;
                    z-index: 0;
                }
                .flow-line-progress {
                    height: 100%;
                    background: linear-gradient(90deg, #10b981 0%, #3b82f6 100%);
                    transition: width 0.5s;
                }

                /* Calendar */
                .simple-calendar {
                    width: 100%;
                    background: #ffffff;
                    padding: 20px;
                    border-radius: 12px;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                }
                .calendar-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 16px;
                }
                .calendar-header button {
                    background: #4a9dae;
                    color: white;
                    border: none;
                    padding: 8px 14px;
                    border-radius: 8px;
                    cursor: pointer;
                    font-weight: 600;
                }
                #calendar-month {
                    font-size: 18px;
                    font-weight: 700;
                    color: #1f2937;
                    text-transform: uppercase;
                }
                .calendar-days {
                    display: grid;
                    grid-template-columns: repeat(7, 1fr);
                    text-align: center;
                    gap: 4px;
                    margin-bottom: 8px;
                }
                .calendar-days div {
                    font-weight: 700;
                    font-size: 12px;
                    color: #6b7280;
                    padding: 8px;
                    text-transform: uppercase;
                }
                .calendar-dates {
                    display: grid;
                    grid-template-columns: repeat(7, 1fr);
                    gap: 4px;
                }
                .calendar-dates div {
                    aspect-ratio: 1;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 8px;
                    font-size: 14px;
                    font-weight: 500;
                    cursor: pointer;
                    position: relative;
                    transition: all 0.3s;
                    min-height: 40px;
                }
                .calendar-dates .available { background: #f3f4f6; color: #374151; }
                .calendar-dates .available:hover { background: #4a9dae; color: white; transform: scale(1.1); }
                .calendar-dates .pending { background: #fef3c7; color: #92400e; border: 2px solid #f59e0b; }
                .calendar-dates .division-approved { background: #dbeafe; color: #1e40af; border: 2px solid #3b82f6; }
                .calendar-dates .fully-approved { background: #d1fae5; color: #065f46; border: 2px solid #10b981; }
                .calendar-dates .in-use { background: #fee2e2; color: #991b1b; border: 2px solid #dc2626; font-weight: 700; }

                /* Calendar Legend */
                .calendar-legend { display: flex; gap: 16px; margin-top: 16px; flex-wrap: wrap; font-size: 12px; }
                .calendar-legend span { display: flex; align-items: center; gap: 6px; }
                .calendar-legend .available-box { color: #374151; }
                .calendar-legend .pending-box { color: #92400e; }
                .calendar-legend .division-box { color: #1e40af; }
                .calendar-legend .approved-box { color: #065f46; }
                .calendar-legend .inuse-box { color: #dc2626; }

                /* Tooltip */
                .calendar-tooltip {
                    position: fixed;
                    background: rgba(31, 41, 55, 0.95);
                    color: white;
                    padding: 12px 16px;
                    border-radius: 8px;
                    font-size: 12px;
                    z-index: 10000;
                    pointer-events: none;
                    opacity: 0;
                    transition: opacity 0.3s;
                    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
                    max-width: 280px;
                }
                .calendar-tooltip.visible { opacity: 1; }
                .calendar-tooltip .tooltip-header {
                    font-weight: 700;
                    margin-bottom: 8px;
                    color: #4a9dae;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
                    padding-bottom: 6px;
                }
                .calendar-tooltip .tooltip-row {
                    display: flex;
                    justify-content: space-between;
                    margin: 4px 0;
                    gap: 12px;
                }
                .calendar-tooltip .tooltip-label { color: #9ca3af; }
                .calendar-tooltip .tooltip-value { font-weight: 600; }

                /* Status Badge */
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
                .status-badge.pending { background: #fef3c7; color: #92400e; }
                .status-badge.division-approved { background: #dbeafe; color: #1e40af; }
                .status-badge.fully-approved { background: #d1fae5; color: #065f46; }
                .status-badge.rejected { background: #fee2e2; color: #991b1b; }

                /* Action Buttons */
                .action-btn {
                    padding: 8px 14px;
                    border: none;
                    border-radius: 6px;
                    font-size: 12px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.3s;
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    text-decoration: none;
                }
                .action-btn.view {
                    background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%);
                    color: white;
                }
                .action-btn.download {
                    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                    color: white;
                }

                /* Modal */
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
                .modal.active { display: flex; }
                .modal-content {
                    background-color: white;
                    border-radius: 16px;
                    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                    max-width: 500px;
                    width: 90%;
                    max-height: 90vh;
                    overflow-y: auto;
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
                .close {
                    background: none;
                    border: none;
                    color: white;
                    font-size: 24px;
                    cursor: pointer;
                }

                /* Request History */
                .request-history {
                    background: white;
                    border-radius: 12px;
                    padding: 20px;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                    margin-top: 24px;
                }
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

                /* Form Styles */
                .form-group { margin-bottom: 16px; }
                .form-group label {
                    display: block;
                    margin-bottom: 6px;
                    font-weight: 600;
                    color: #374151;
                    font-size: 14px;
                }
                .form-group input,
                .form-group select,
                .form-group textarea {
                    width: 100%;
                    padding: 10px 12px;
                    border: 1px solid #d1d5db;
                    border-radius: 8px;
                    font-size: 14px;
                    transition: border-color 0.2s;
                }
                .form-group input:focus,
                .form-group select:focus,
                .form-group textarea:focus {
                    outline: none;
                    border-color: #4a9dae;
                }
                .vehicle-details {
                    display: grid;
                    grid-template-columns: 2fr 1fr;
                    gap: 8px;
                }
                .time-range {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 8px;
                }
                .submit-btn {
                    background: linear-gradient(135deg, #4a9dae 0%, #2c7080 100%);
                    color: white;
                    padding: 14px 32px;
                    font-size: 16px;
                    border-radius: 8px;
                    border: none;
                    cursor: pointer;
                    font-weight: 600;
                    box-shadow: 0 4px 12px rgba(74, 157, 174, 0.3);
                }

                /* Flash Message Styles */
                .flash-message {
                    padding: 14px 20px;
                    margin-bottom: 20px;
                    border-radius: 8px;
                    font-size: 14px;
                    font-weight: 500;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    animation: slideDown 0.3s ease;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                }
                .flash-message.success {
                    background: #d1fae5;
                    color: #065f46;
                    border-left: 4px solid #10b981;
                }
                .flash-message.error {
                    background: #fee2e2;
                    color: #991b1b;
                    border-left: 4px solid #ef4444;
                }
                .flash-message.info {
                    background: #dbeafe;
                    color: #1e40af;
                    border-left: 4px solid #3b82f6;
                }
                @keyframes slideDown {
                    from { opacity: 0; transform: translateY(-10px); }
                    to { opacity: 1; transform: translateY(0); }
                }


                /* Flatpickr booking density indicators - using classes instead of inline styles */
                .flatpickr-day.has-booking {
                    position: relative;
                    font-weight: 700;
                }
                .flatpickr-day.has-booking::after {
                    content: '';
                    position: absolute;
                    bottom: 2px;
                    left: 50%;
                    transform: translateX(-50%);
                    width: 4px;
                    height: 4px;
                    border-radius: 50%;
                }
                .flatpickr-day.booking-low {
                    color: #1e40af;
                }
                .flatpickr-day.booking-low::after {
                    background: #3b82f6;
                }
                .flatpickr-day.booking-medium {
                    color: #92400e;
                    background: #fef3c7 !important; /* Use !important carefully, or rely on specificity */
                }
                .flatpickr-day.booking-medium::after {
                    background: #f59e0b;
                }
                .flatpickr-day.booking-high {
                    color: #991b1b;
                    background: #fee2e2 !important;
                }
                .flatpickr-day.booking-high::after {
                    background: #ef4444;
                }
                /* Ensure hover and selected states still work */
                .flatpickr-day.booking-low:hover,
                .flatpickr-day.booking-medium:hover,
                .flatpickr-day.booking-high:hover {
                    background: #4a9dae !important;
                    color: white !important;
                    border-color: #4a9dae !important;
                }
                .flatpickr-day.selected,
                .flatpickr-day.startRange,
                .flatpickr-day.endRange {
                    background: #4a9dae !important;
                    color: white !important;
                    border-color: #4a9dae !important;
                }
            </style>
            
        </head>

    <body>

        <header class="header">
            <div class="header-container">
                <div class="logo">
                    <div class="logo-circle">
                        <img src="img//logo_denr.png" height="50" width="50">
                    </div>
                    <span class="logo-text">DENR9 IIS</span>
                </div>

                <div class="menu-toggle" id="menuToggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                <nav class="nav" id="navMenu">
                    <a href="../../menu.php" class="nav-link">HOME</a>
                    <a href="../tops/index.php" class="nav-link">TRAVEL ORDER</a>
                    <a href="#" class="nav-link">PAYROLL</a>
                    <a href="#" class="nav-link">SPICS</a>
                    <a href="#" class="nav-link">PROCUREMENT</a>
                    <a href="#" class="nav-link dropdown">CENRO <span class="arrow">▼</span></a>
                    <a href="#" class="nav-link dropdown">ICT <span class="arrow">▼</span></a>
                </nav>
                
                <!-- Show user info from main system -->
                <div class="user-icon" style="display: flex; align-items: center; gap: 10px; color: white;">
                    <span style="font-size: 14px;">
                        <?php echo htmlspecialchars($fullname); ?>
                        <?php if ($is_admin): ?><span style="color: #ff6b6b;"></span>
                        <?php elseif ($is_division): ?><span style="color: #4a9dae;"></span>
                        <?php endif; ?>
                    </span>
                    <svg width="32" height="32" viewBox="0 0 32 32">
                        <circle cx="16" cy="16" r="15" fill="white" />
                        <circle cx="16" cy="12" r="5" fill="#5a9fae" />
                        <path d="M5 28 Q5 20 16 20 T27 28" fill="#5a9fae" />
                    </svg>
                </div>
            </div>
        </header>



        <!-- Welcome -->
        <section class="welcome-section">
            <div class="container">
                <h1 class="welcome-text">Welcome! <?php echo htmlspecialchars($fullname); ?></h1>
                <p style="color: rgba(255,255,255,0.8); font-size: 14px; margin-top: 5px;">
                    Government Transport Scheduler • <?php echo date('F d, Y'); ?>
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
                    <a href="req-dash.php">Dashboard</a>
                    <a href="req-main.php">Building Maintenance</a>
                    <a href="req-gts.php">Government Transport Scheduler</a>
                    
                    <?php if ($is_admin || $is_division): ?>
                    <h2>Other</h2>
                        <?php if ($is_admin): ?>
                        <a href="req-main-up.php">Building Services Request</a>
                        <a href="req-gts-up.php">Government Vehicle Request</a>
                        <?php endif; ?>
                        <?php if ($is_division): ?>
                        <a href="req-gts-div.php" style="padding-left: 30px;">Division Approval Request</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="page-wrapper" style="flex: 1; max-width: 1200px;">
                    
                    <!-- Flash Message Display -->
                    <?php if (isset($_SESSION['flash'])): ?>
                        <div class="flash-message <?php echo $_SESSION['flash']['type']; ?>">
                            <i class="fas fa-<?php echo $_SESSION['flash']['type'] === 'success' ? 'check-circle' : ($_SESSION['flash']['type'] === 'error' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
                            <?php echo htmlspecialchars($_SESSION['flash']['message']); ?>
                        </div>
                        <?php unset($_SESSION['flash']); ?>
                    <?php endif; ?>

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
                                    <div class="stat-label">Pending</div>
                                    <div class="stat-value"><?php echo $stats['pending_count'] ?? 0; ?></div>
                                </div>
                                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                            </div>
                        </div>
                        <div class="stat-card division-approved">
                            <div class="stat-header">
                                <div>
                                    <div class="stat-label">Division Approved</div>
                                    <div class="stat-value"><?php echo $stats['division_approved_count'] ?? 0; ?></div>
                                </div>
                                <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                            </div>
                        </div>
                        <div class="stat-card admin-approved">
                            <div class="stat-header">
                                <div>
                                    <div class="stat-label">Fully Approved</div>
                                    <div class="stat-value"><?php echo $stats['admin_approved_count'] ?? 0; ?></div>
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
                                    <div class="stat-label">Today's Travels</div>
                                    <div class="stat-value"><?php echo $stats['today_travels'] ?? 0; ?></div>
                                </div>
                                <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Flow Status -->
                    <div class="status-flow">
                        <h4><i class="fas fa-route"></i> Request Approval Process</h4>
                        <div class="flow-steps">
                            <div class="flow-line">
                                <div class="flow-line-progress" style="width: <?php echo (($currentStep - 1) / 3) * 100; ?>%;"></div>
                            </div>
                            <div class="flow-step <?php echo ($currentStep >= 1) ? 'completed' : ''; ?> <?php echo ($currentStep == 1) ? 'active' : ''; ?>">
                                <div class="step-icon"><i class="fas fa-<?php echo ($currentStep > 1) ? 'check' : 'paper-plane'; ?>"></i></div>
                                <div class="step-label">Submit</div>
                            </div>
                            <div class="flow-step <?php echo ($currentStep >= 2) ? 'completed' : ''; ?> <?php echo ($currentStep == 2) ? 'active' : ''; ?> <?php echo ($currentStep == 0) ? 'rejected' : ''; ?>">
                                <div class="step-icon">
                                    <?php if ($currentStep == 0): ?><i class="fas fa-times"></i>
                                    <?php elseif ($currentStep > 2): ?><i class="fas fa-check"></i>
                                    <?php else: ?><i class="fas fa-building"></i><?php endif; ?>
                                </div>
                                <div class="step-label"><?php echo ($currentStep == 0) ? 'Rejected' : 'Division<br>Review'; ?></div>
                            </div>
                            <div class="flow-step <?php echo ($currentStep >= 3) ? 'completed' : ''; ?> <?php echo ($currentStep == 3) ? 'active' : ''; ?>">
                                <div class="step-icon"><i class="fas fa-<?php echo ($currentStep > 3) ? 'check' : 'user-shield'; ?>"></i></div>
                                <div class="step-label">Admin<br>Approval</div>
                            </div>
                        </div>
                    </div>

                    <!-- Calendar -->
                    <div class="section-header">
                        <h2 class="section-title"><i class="fas fa-calendar-alt"></i> Vehicle Booking Calendar</h2>
                        <span style="font-size: 13px; color: #e71212;"><i class="fas fa-info-circle"></i> Book 2 days in advance for approval</span>
                    </div>

                    <div class="simple-calendar">
                        <div class="calendar-header">
                            <button onclick="prevMonth()"><i class="fas fa-chevron-left"></i></button>
                            <h4 id="calendar-month"></h4>
                            <button onclick="nextMonth()"><i class="fas fa-chevron-right"></i></button>
                        </div>
                        <div class="calendar-days">
                            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                        </div>
                        <div id="calendar-dates" class="calendar-dates"></div>
                        <div class="calendar-legend">
                            <span class="available-box"><i class="fas fa-circle"></i> Available</span>
                            <span class="pending-box"><i class="fas fa-clock"></i> Waiting for Approval</span>
                            <span class="division-box"><i class="fas fa-check"></i> Division Approved</span>
                            <span class="approved-box"><i class="fas fa-check-double"></i> Fully Approved</span>
                            <span class="inuse-box"><i class="fas fa-car"></i> In Use</span>
                        </div>
                    </div>
                    <div id="calendarTooltip" class="calendar-tooltip"></div>

                    <!-- Request Form -->
                    <div class="page-header" style="margin-top: 32px;">
                        <h2><i class="fas fa-plus-circle" style="color: #4a9dae;"></i> Request New Vehicle</h2>
                    </div>

                    <div class="form-wrapper">
                        <div class="form-container" style="max-width: 900px; margin: 0 auto;">
                            <h3><i class="fas fa-clipboard-list"></i> Request Form</h3>
                            <form method="POST" action="function.php">
                                <div class="grid-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                    <!-- Vehicle Selection -->
                                    <div class="form-group">
                                        <label>Vehicle <span style="color: #ef4444;">*</span></label>
                                        <select id="vehicleSelect" name="vehicleSelect" required>
                                            <option value="">Select Vehicle</option>
                                            <?php while($vehicle = mysqli_fetch_assoc($vehicles_query)): ?>
                                                <option value="<?php echo $vehicle['id']; ?>" 
                                                        data-plate="<?php echo htmlspecialchars($vehicle['plate_no']); ?>"
                                                        data-capacity="<?php echo $vehicle['capacity']; ?>">
                                                    <?php echo htmlspecialchars($vehicle['vehicle_name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Vehicle Details</label>
                                        <div class="vehicle-details">
                                            <input type="text" id="plateNo" name="plateNo" placeholder="Plate No." readonly>
                                            <input type="text" id="capacity" name="capacity" placeholder="Capacity" readonly>
                                        </div>
                                    </div>

                                    <!-- Driver Selection -->
                                    <div class="form-group">
                                        <label>Select Driver <span style="color: #ef4444;">*</span></label>
                                        <select id="driverSelect" name="driverSelect" required>
                                            <option value="">Select Driver</option>
                                            <?php foreach($drivers_array as $driver): ?>
                                                <option value="<?php echo $driver['id']; ?>"
                                                        data-assignment="<?php echo htmlspecialchars($driver['assignment']); ?>"
                                                        data-vehicle-id="<?php echo $driver['vehicle_id']; ?>">
                                                    <?php echo htmlspecialchars($driver['full_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>Office Assignment</label>
                                        <input type="text" id="officeAssignment" name="officeAssignment" placeholder="Office Assignment" readonly>
                                    </div>

                                    <div class="form-group">
                                        <label>Destination <span style="color: #ef4444;">*</span></label>
                                        <input type="text" id="destination" name="destination" placeholder="Destination" required>
                                    </div>

                                    <div class="form-group">
                                        <label>Select Travel Date <span style="color: #ef4444;">*</span></label>
                                        <input type="text" id="dateRange" name="dateRange" placeholder="Select departure and return date" readonly>
                                    </div>

                                    <input type="hidden" name="departure_date" id="departure_date">
                                    <input type="hidden" name="return_date" id="return_date">

                                    <div class="form-group">
                                        <label>Select Time <span style="color: #ef4444;">*</span></label>
                                        <div class="time-range">
                                            <input type="text" id="start_time" name="start_time" placeholder="e.g. 08:00 AM">
                                            <input type="text" id="end_time" name="end_time" placeholder="e.g. 05:00 PM">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label>Purpose of Travel <span style="color: #ef4444;">*</span></label>
                                        <input type="text" id="purpose" name="purpose" placeholder="Purpose" required>
                                    </div>

                                    <div class="form-group" style="grid-column: span 2;">
                                        <label>Passengers <span style="color: #ef4444;">*</span></label>
                                        <textarea id="passengers" name="passengers" rows="3" placeholder="Enter passenger names, one per line or separated by commas" required></textarea>
                                    </div>
                                </div>

                                <div class="submit-section" style="text-align: center; margin-top: 24px;">
                                    <button type="submit" class="submit-btn" name="submit">
                                        <i class="fas fa-paper-plane"></i> Submit Request
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- My Request History -->
                        <div class="request-history">
                            <h3><i class="fas fa-history"></i> My Request History</h3>
                            <div class="table-container">
                                <table id="statusTable" style="width: 100%; border-collapse: collapse;">
                                    <thead>
                                        <tr style="background: #f8fafc;">
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">No</th>
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">Vehicle</th>
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">Driver</th>
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">Date</th>
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">Time</th>
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">Destination</th>
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">Status</th>
                                            <th style="padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="statusTableBody">
                                        <?php
                                        $query = "SELECT v.*, 
                                            ve.vehicle_name, ve.plate_no, ve.capacity,
                                            d.full_name as driver_name, d.assignment as office_assignment,
                                            CASE 
                                                WHEN v.admin_approval = 'Approved' THEN 'Fully Approved'
                                                WHEN v.approval = 'Approved' AND v.admin_approval IS NULL THEN 'Division Approved'
                                                WHEN v.approval = 'Pending' THEN 'Pending'
                                                WHEN v.approval = 'Rejected' OR v.admin_approval = 'Rejected' THEN 'Rejected'
                                                ELSE 'Pending'
                                            END as display_status,
                                            CASE 
                                                WHEN v.admin_approval = 'Approved' THEN 'fully-approved'
                                                WHEN v.approval = 'Approved' AND v.admin_approval IS NULL THEN 'division-approved'
                                                WHEN v.approval = 'Pending' THEN 'pending'
                                                WHEN v.approval = 'Rejected' OR v.admin_approval = 'Rejected' THEN 'rejected'
                                                ELSE 'pending'
                                            END as status_class
                                        FROM vehicle_requests v
                                        LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
                                        LEFT JOIN drivers d ON v.driver_id = d.id
                                        WHERE v.requesting_officer = '$fullname'
                                        ORDER BY v.id DESC";

                                        $result = mysqli_query($con, $query);
                                        
                                        if (!$result) {
                                            echo "<tr><td colspan='8' style='text-align:center; color:red; padding: 24px;'>";
                                            echo "SQL Error: " . mysqli_error($con);
                                            echo "</td></tr>";
                                        } else {
                                            $count = 1;
                                            
                                            if (mysqli_num_rows($result) > 0) {
                                                while ($row = mysqli_fetch_assoc($result)) {
                                                    echo "<tr style='border-bottom: 1px solid #e5e7eb;'>";
                                                    echo "<td style='padding: 12px;'>".$count++."</td>";
                                                    echo "<td style='padding: 12px;'><strong>{$row['vehicle_name']}</strong><br><small style='color: #6b7280;'>{$row['plate_no']}</small></td>";
                                                    echo "<td style='padding: 12px;'>{$row['driver_name']}</td>";
                                                    echo "<td style='padding: 12px;'>".date("M d", strtotime($row['departure_date']))." - ".date("M d, Y", strtotime($row['return_date']))."</td>";
                                                    echo "<td style='padding: 12px;'>".date("h:i A", strtotime($row['start_time']))." - ".date("h:i A", strtotime($row['end_time']))."</td>";
                                                    echo "<td style='padding: 12px;'>{$row['destination']}</td>";
                                                    echo "<td style='padding: 12px;'><span class='status-badge {$row['status_class']}'>{$row['display_status']}</span></td>";
                                                    echo "<td style='padding: 12px;'>";
                                                    
                                                    $isFullyApproved = ($row['admin_approval'] == 'Approved');
                                                    $hasFile = !empty($row['trip_ticket_file']);
                                                    $isPending = ($row['approval'] == 'Pending');
                                                    $isDivisionApproved = ($row['approval'] == 'Approved' && empty($row['admin_approval']));
                                                    $isRejected = ($row['approval'] == 'Rejected' || $row['admin_approval'] == 'Rejected');

                                                    if ($isFullyApproved && $hasFile) {
                                                        echo '<a href="'.$row['trip_ticket_file'].'" target="_blank" class="action-btn download"><i class="fas fa-file-download"></i> Download</a>';
                                                    } elseif ($isFullyApproved && !$hasFile) {
                                                        echo '<span style="color: #10b981; font-size: 12px;"><i class="fas fa-check-circle"></i> Approved</span>';
                                                    } elseif ($isPending) {
                                                        echo '<span style="color: #f59e0b; font-size: 12px;"><i class="fas fa-clock"></i> Pending</span>';
                                                    } elseif ($isDivisionApproved) {
                                                        echo '<span style="color: #3b82f6; font-size: 12px;"><i class="fas fa-check"></i> Division OK</span>';
                                                    } elseif ($isRejected) {
                                                        echo '<span style="color: #ef4444; font-size: 12px;"><i class="fas fa-times"></i> Rejected</span>';
                                                    } else {
                                                        echo '<button class="action-btn view" onclick="viewRequestDetails('.$row['id'].')"><i class="fas fa-eye"></i> View</button>';
                                                    }
                                                    
                                                    echo "</td>";
                                                    echo "</tr>";
                                                }
                                            } else {
                                                echo "<tr><td colspan='8' style='text-align:center; padding: 24px; color: #6b7280;'>";
                                                echo "<i class='fas fa-inbox' style='font-size: 24px; display: block; margin-bottom: 8px;'></i>";
                                                echo "No requests found for: <strong>" . htmlspecialchars($fullname) . "</strong>";
                                                echo "</td></tr>";
                                            }
                                        }
                                        ?>
                                    </tbody>    
                                </table>
                            </div>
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
                    © 2026 Department of Environment and Natural Resources.
                </div>
                <div class="footer-right">
                    Developed by ICT Unit • Version 1.0
                </div>
            </div>
        </footer>

        <!-- View Request Modal -->
        <div id="viewRequestModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fas fa-info-circle"></i> Request Details</h3>
                    <button class="close" onclick="closeViewModal()">&times;</button>
                </div>
                <div class="modal-body" id="viewRequestContent"></div>
            </div>
        </div>

        <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

        <script>
        // ============================================
        // CALENDAR DATA FROM PHP
        // ============================================
        const calendarBookings = <?php echo json_encode($calendarBookings); ?>;
        let currentDate = new Date();
        const tooltip = document.getElementById('calendarTooltip');

        function renderCalendar() {
        const monthDisplay = document.getElementById("calendar-month");
        const datesContainer = document.getElementById("calendar-dates");
        datesContainer.innerHTML = "";

        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();
        const firstDay = new Date(year, month, 1).getDay();
        const lastDate = new Date(year, month + 1, 0).getDate();

        monthDisplay.innerText = currentDate.toLocaleString("default", { month: "long", year: "numeric" });

        for (let i = 0; i < firstDay; i++) datesContainer.innerHTML += "<div></div>";

        for (let day = 1; day <= lastDate; day++) {
            let fullDateStr = `${year}-${String(month + 1).padStart(2,"0")}-${String(day).padStart(2,"0")}`;
            let currentDayDate = new Date(year, month, day, 12, 0, 0);

            let dayDiv = document.createElement("div");
            dayDiv.innerText = day;

            let dayBookings = calendarBookings.filter(booking => {
                let start = new Date(booking.departure_date);
                let end = new Date(booking.return_date);
                start.setHours(0, 0, 0, 0);
                end.setHours(23, 59, 59, 999);
                return currentDayDate >= start && currentDayDate <= end;
            });

            let statusClass = "available";
            let tooltipContent = "";
            let hasActiveBooking = false;  // ← NEW: track if any non-completed booking exists

            if (dayBookings.length > 0) {
                const today = new Date();
                today.setHours(0, 0, 0, 0);

                // ─────────────────────────────────────────────
                // MULTI-BOOKING LOGIC: Determine day status from ALL bookings
                // Priority: In Use > Pending > Division Approved > Fully Approved > Completed
                // ─────────────────────────────────────────────
                let dayStatuses = dayBookings.map(booking => {
                    const [dy, dm, dd] = booking.departure_date.split('-').map(Number);
                    const [ry, rm, rd] = booking.return_date.split('-').map(Number);
                    const depDate = new Date(dy, dm - 1, dd, 0, 0, 0);
                    const retDate = new Date(ry, rm - 1, rd, 23, 59, 59);

                    if (booking.approval === 'Pending') {
                        return { class: 'pending', label: 'Waiting for Approval', color: '#f59e0b', priority: 4, completed: false };
                    } else if (booking.approval === 'Approved' && !booking.admin_approval) {
                        return { class: 'division-approved', label: 'Division Approved', color: '#3b82f6', priority: 3, completed: false };
                    } else if (booking.admin_approval === 'Approved') {
                        if (today >= depDate && today <= retDate) {
                            return { class: 'in-use', label: 'In Use', color: '#dc2626', priority: 5, completed: false };
                        } else if (today > retDate) {
                            return { class: 'completed', label: 'Completed', color: '#6b7280', priority: 1, completed: true };
                        } else {
                            return { class: 'fully-approved', label: 'Fully Approved', color: '#10b981', priority: 2, completed: false };
                        }
                    }
                    return { class: 'available', label: 'Available', color: '#6b7280', priority: 0, completed: false };
                });

                // Check if there's at least one non-completed booking
                hasActiveBooking = dayStatuses.some(s => !s.completed);

                // Pick the highest priority status for the day's visual styling
                dayStatuses.sort((a, b) => b.priority - a.priority);
                let dominantStatus = dayStatuses[0];

                statusClass = dominantStatus.class;

                // ─────────────────────────────────────────────
                // TOOLTIP: Show ALL bookings for this day
                // ─────────────────────────────────────────────
                tooltipContent = `<div class="tooltip-header">${fullDateStr} — ${dayBookings.length} Booking${dayBookings.length > 1 ? 's' : ''}</div>`;

                dayBookings.forEach((booking, index) => {
                    const [dy, dm, dd] = booking.departure_date.split('-').map(Number);
                    const [ry, rm, rd] = booking.return_date.split('-').map(Number);
                    const depDate = new Date(dy, dm - 1, dd, 0, 0, 0);
                    const retDate = new Date(ry, rm - 1, rd, 23, 59, 59);
                    
                    let bkgStatus = "";
                    let bkgColor = "";
                    let bkgClass = "";
                    let isCompleted = false;

                    if (booking.approval === 'Pending') {
                        bkgStatus = "Waiting for Approval";
                        bkgColor = "#f59e0b";
                        bkgClass = "pending";
                    } else if (booking.approval === 'Approved' && !booking.admin_approval) {
                        bkgStatus = "Division Approved";
                        bkgColor = "#3b82f6";
                        bkgClass = "division-approved";
                    } else if (booking.admin_approval === 'Approved') {
                        if (today >= depDate && today <= retDate) {
                            bkgStatus = "In Use";
                            bkgColor = "#dc2626";
                            bkgClass = "in-use";
                        } else if (today > retDate) {
                            bkgStatus = "Completed";
                            bkgColor = "#6b7280";
                            bkgClass = "completed";
                            isCompleted = true;  // ← mark as completed
                        } else {
                            bkgStatus = "Fully Approved";
                            bkgColor = "#10b981";
                            bkgClass = "fully-approved";
                        }
                    }

                    // Only add to tooltip if NOT completed
                    if (!isCompleted) {
                        tooltipContent += `
                            <div style="margin: 8px 0; padding: 8px; background: rgba(255,255,255,0.08); border-radius: 6px; border-left: 3px solid ${bkgColor};">
                                <div style="font-weight: 700; font-size: 13px; margin-bottom: 4px;">
                                    <span style="color: ${bkgColor};">●</span> 🚗 ${booking.vehicleSelect} → ${booking.destination}
                                </div>
                                <div style="font-size: 11px; color: #9ca3af; display: grid; gap: 2px;">
                                    <div><span style="color: #6b7280;">Requester:</span> <span style="color: #fbbf24; font-weight: 600;">${booking.requesting_officer || "N/A"}</span></div>
                                    <div><span style="color: #6b7280;">Driver:</span> ${booking.driverSelect || "N/A"}</div>
                                    <div><span style="color: #6b7280;">Plate:</span> ${booking.plate_no || "N/A"}</div>
                                    <div><span style="color: #6b7280;">Status:</span> <span style="color: ${bkgColor}; font-weight: 600;">${bkgStatus}</span></div>
                                </div>
                            </div>
                        `;
                    }
                });

                // Only attach tooltip and styling if there's at least one ACTIVE (non-completed) booking
                if (hasActiveBooking) {
                    dayDiv.addEventListener('mouseenter', (e) => showTooltip(e, tooltipContent));
                    dayDiv.addEventListener('mouseleave', hideTooltip);
                    dayDiv.addEventListener('mousemove', moveTooltip);
                } else {
                    // All bookings are completed — treat as available (click to select date)
                    statusClass = "available";
                    dayDiv.addEventListener("click", () => {
                        document.getElementById("dateRange").value = fullDateStr;
                    });
                }

            } else {
                dayDiv.addEventListener("click", () => {
                    document.getElementById("dateRange").value = fullDateStr;
                });
            }

            dayDiv.classList.add(statusClass);
            datesContainer.appendChild(dayDiv);
        }
    }

        function getStatusColor(booking) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const depDate = new Date(booking.departure_date + 'T00:00:00');
            const retDate = new Date(booking.return_date + 'T23:59:59');
            const isBefore = (today < depDate);
            const isDuring = (today >= depDate && today <= retDate);
            const isAfter = (today > retDate);

            if (booking.approval === 'Pending') return '#f59e0b';
            if (booking.approval === 'Rejected' || booking.admin_approval === 'Rejected') return '#ef4444';
            if (booking.approval === 'Approved' && !booking.admin_approval) return '#3b82f6';
            if (booking.admin_approval === 'Approved') {
                if (isDuring) return '#dc2626';      // In Use - red
                if (isAfter) return '#6b7280';        // Completed - gray
                return '#10b981';                     // Future - green
            }
            return '#6b7280';
        }

        function showTooltip(e, content) {
            tooltip.innerHTML = content;
            tooltip.classList.add('visible');
            moveTooltip(e);
        }

        function hideTooltip() {
            tooltip.classList.remove('visible');
        }

        function moveTooltip(e) {
            const x = e.clientX + 15;
            const y = e.clientY + 15;
            const rect = tooltip.getBoundingClientRect();
            const winWidth = window.innerWidth;
            const winHeight = window.innerHeight;

            let finalX = x;
            let finalY = y;

            if (x + rect.width > winWidth) finalX = e.clientX - rect.width - 10;
            if (y + rect.height > winHeight) finalY = e.clientY - rect.height - 10;

            tooltip.style.left = finalX + 'px';
            tooltip.style.top = finalY + 'px';
        }

        function prevMonth() {
            currentDate.setMonth(currentDate.getMonth() - 1);
            renderCalendar();
        }

        function nextMonth() {
            currentDate.setMonth(currentDate.getMonth() + 1);
            renderCalendar();
        }

        function viewRequestDetails(id) {
            const booking = calendarBookings.find(b => b.id == id);
            if (!booking) return;

            const content = document.getElementById('viewRequestContent');
            content.innerHTML = `
                <div style="display: grid; gap: 12px;">
                    <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border-left: 4px solid #8b5cf6;">
                        <strong style="color: #8b5cf6; font-size: 12px; text-transform: uppercase;">Requester</strong>
                        <div style="font-size: 16px; font-weight: 600; margin-top: 4px;">${booking.requesting_officer || "N/A"}</div>
                    </div>
                    <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border-left: 4px solid #4a9dae;">
                        <strong style="color: #4a9dae; font-size: 12px; text-transform: uppercase;">Vehicle</strong>
                        <div style="font-size: 16px; font-weight: 600; margin-top: 4px;">${booking.vehicleSelect}</div>
                        <div style="font-size: 13px; color: #6b7280;">${booking.plate_no} • Capacity: ${booking.capacity}</div>
                    </div>
                    <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border-left: 4px solid #3b82f6;">
                        <strong style="color: #3b82f6; font-size: 12px; text-transform: uppercase;">Driver & Assignment</strong>
                        <div style="font-size: 14px; margin-top: 4px;"><strong>Driver:</strong> ${booking.driverSelect}</div>
                        <div style="font-size: 14px; color: #6b7280;"><strong>Office:</strong> ${booking.officeAssignment}</div>
                    </div>
                    <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border-left: 4px solid #f59e0b;">
                        <strong style="color: #f59e0b; font-size: 12px; text-transform: uppercase;">Travel Details</strong>
                        <div style="font-size: 14px; margin-top: 4px;"><strong>Destination:</strong> ${booking.destination}</div>
                        <div style="font-size: 14px;"><strong>Date:</strong> ${new Date(booking.departure_date).toLocaleDateString()} - ${new Date(booking.return_date).toLocaleDateString()}</div>
                        <div style="font-size: 14px;"><strong>Time:</strong> ${booking.start_time} - ${booking.end_time}</div>
                        <div style="font-size: 14px; margin-top: 8px; font-style: italic; color: #92400e;"><strong>Purpose:</strong> ${booking.purpose}</div>
                    </div>
                    <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border-left: 4px solid #10b981;">
                        <strong style="color: #10b981; font-size: 12px; text-transform: uppercase;">Status</strong>
                        <div style="margin-top: 4px;">
                            <span class="status-badge" style="background: ${getStatusColor(booking)}20; color: ${getStatusColor(booking)};">${booking.display_status}</span>
                        </div>
                    </div>
                </div>
                <div style="text-align: right; margin-top: 20px;">
                    <button onclick="closeViewModal()" style="padding: 10px 20px; background: linear-gradient(135deg, #4a9dae 0%, #5aafbe 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">
                        <i class="fas fa-check"></i> Close
                    </button>
                </div>
            `;
            document.getElementById('viewRequestModal').classList.add('active');
        }

        function closeViewModal() {
            document.getElementById('viewRequestModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('viewRequestModal');
            if (event.target === modal) {
                modal.classList.remove('active');
            }
        }

        // ============================================
        // VEHICLE AND DRIVER SELECTION LOGIC - FIXED
        // ============================================
        document.addEventListener('DOMContentLoaded', function() {
            const vehicleSelect = document.getElementById('vehicleSelect');
            const driverSelect = document.getElementById('driverSelect');
            const plateNo = document.getElementById('plateNo');
            const capacity = document.getElementById('capacity');
            const officeAssignment = document.getElementById('officeAssignment');

            // Track if we're in "manual driver change mode" to prevent vehicle clearing
            let manualDriverChange = false;

            // VEHICLE SELECTION: Auto-fills Plate/Capacity → Auto-fills assigned Driver → Auto-fills Office Assignment
            vehicleSelect.addEventListener('change', function() {
                // Reset manual mode when vehicle changes
                manualDriverChange = false;
                
                const selectedOption = this.options[this.selectedIndex];
                
                if (this.value) {
                    // 1. Auto-fill Vehicle Details (Plate & Capacity)
                    plateNo.value = selectedOption.getAttribute('data-plate') || '';
                    capacity.value = selectedOption.getAttribute('data-capacity') || '';
                    
                    // 2. Auto-select assigned driver based on vehicle_id
                    const vehicleId = this.value;
                    let driverFound = false;
                    
                    for (let i = 0; i < driverSelect.options.length; i++) {
                        if (driverSelect.options[i].getAttribute('data-vehicle-id') === vehicleId) {
                            driverSelect.selectedIndex = i;
                            driverFound = true;
                            
                            // 3. Auto-fill Office Assignment from driver's assignment
                            officeAssignment.value = driverSelect.options[i].getAttribute('data-assignment') || '';
                            break;
                        }
                    }
                    
                    // Vehicle has no assigned driver: Driver dropdown stays at "Select Driver", Office Assignment empty
                    if (!driverFound) {
                        driverSelect.selectedIndex = 0; // "Select Driver"
                        officeAssignment.value = '';    // Empty
                    }
                } else {
                    // Clear Vehicle: Clears all fields
                    plateNo.value = '';
                    capacity.value = '';
                    driverSelect.selectedIndex = 0;
                    officeAssignment.value = '';
                }
            });

            // MANUALLY CHANGE DRIVER: Only driver changes, Office Assignment STAYS LOCKED to vehicle
            driverSelect.addEventListener('change', function() {
                // INTENTIONALLY EMPTY — Office Assignment stays locked to the vehicle
                // Plate No and Capacity stay locked to the vehicle
                // Only the driver selection changes for form submission
            });

            // ============================================
            // HYBRID AVAILABILITY: Date warning + Vehicle/Driver block
            // ============================================
            
            // Create warning element (hidden by default)
            const dateWarningDiv = document.createElement('div');
            dateWarningDiv.id = 'dateWarning';
            dateWarningDiv.style.cssText = 'display:none; padding:10px 14px; margin-top:8px; border-radius:6px; font-size:13px; font-weight:500;';
            document.getElementById('dateRange').parentNode.appendChild(dateWarningDiv);
            
            // When vehicle is selected, check availability
            vehicleSelect.addEventListener('change', function() {
                if (this.value) {
                    const selectedOption = this.options[this.selectedIndex];
                    plateNo.value = selectedOption.getAttribute('data-plate') || '';
                    capacity.value = selectedOption.getAttribute('data-capacity') || '';
                    
                    const vehicleId = this.value;
                    let driverFound = false;
                    for (let i = 0; i < driverSelect.options.length; i++) {
                        if (driverSelect.options[i].getAttribute('data-vehicle-id') === vehicleId) {
                            driverSelect.selectedIndex = i;
                            driverFound = true;
                            break;
                        }
                    }
                    if (!driverFound) {
                        driverSelect.selectedIndex = 0;
                    }
                    
                    checkAvailability();
                } else {
                    plateNo.value = '';
                    capacity.value = '';
                    driverSelect.selectedIndex = 0;
                    officeAssignment.value = '';
                    hideDateWarning();
                }
            });
            
            // When driver is manually changed, check availability
            driverSelect.addEventListener('change', function() {
                checkAvailability();
            });
            
            function showDateWarning(message, type = 'warning') {
                dateWarningDiv.style.display = 'flex';
                dateWarningDiv.style.alignItems = 'center';
                dateWarningDiv.style.gap = '8px';
                
                if (type === 'error') {
                    dateWarningDiv.style.background = '#fee2e2';
                    dateWarningDiv.style.color = '#991b1b';
                    dateWarningDiv.style.borderLeft = '4px solid #ef4444';
                } else {
                    dateWarningDiv.style.background = '#fef3c7';
                    dateWarningDiv.style.color = '#92400e';
                    dateWarningDiv.style.borderLeft = '4px solid #f59e0b';
                }
                
                dateWarningDiv.innerHTML = `<i class="fas fa-${type === 'error' ? 'times-circle' : 'exclamation-triangle'}"></i> ${message}`;
            }
            
            function hideDateWarning() {
                dateWarningDiv.style.display = 'none';
                dateWarningDiv.innerHTML = '';
            }
            
            function checkAvailability() {
                const vehicleId = vehicleSelect.value;
                const driverId = driverSelect.value;
                const depDate = document.getElementById('departure_date').value;
                const retDate = document.getElementById('return_date').value;
                
                if (!vehicleId || !driverId || !depDate || !retDate) {
                    hideDateWarning();
                    return;
                }
                
                // Show loading on submit button only
                const submitBtn = document.querySelector('button[name="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';
                submitBtn.disabled = true;
                
                fetch(`function.php?checkAvailability=1&vehicle_id=${vehicleId}&driver_id=${driverId}&departure=${depDate}&return=${retDate}`)
                    .then(r => r.json())
                    .then(data => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                        
                        if (!data.available) {
                            // HARD BLOCK: Vehicle or driver is busy
                            showDateWarning(data.message, 'error');
                            // Don't clear form — just show error and let user change selection
                        } else if (data.warnings && data.warnings.length > 0) {
                            // SOFT WARNING: Dates have bookings but vehicle/driver are free
                            showDateWarning(data.warnings.join(' ') + ' Your selected vehicle and driver are available.', 'warning');
                        } else {
                            hideDateWarning();
                        }
                    })
                    .catch(err => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                        console.error('Availability check failed:', err);
                    });
            }

            // Flatpickr Initialization - Allow all dates, show booking density
            flatpickr("#dateRange", {
                mode: "range",
                minDate: "today",
                dateFormat: "Y-m-d",
                onDayCreate: function(dObj, dStr, fp, dayElem) {
                    // Use LOCAL date (not UTC) to avoid Asia/Manila timezone shift
                    const d = dayElem.dateObj;
                    const dateStr = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
                    
                    const dayBookings = calendarBookings.filter(b => {
                        return dateStr >= b.departure_date && dateStr <= b.return_date;
                    });
                    
                    if (dayBookings.length > 0) {
                        // Use CSS class instead of inline style to avoid breaking flatpickr clicks
                        dayElem.classList.add('has-booking');
                        
                        if (dayBookings.length >= 3) {
                            dayElem.classList.add('booking-high');
                            dayElem.title = dayBookings.length + " bookings";
                        } else if (dayBookings.length === 2) {
                            dayElem.classList.add('booking-medium');
                            dayElem.title = "2 bookings";
                        } else {
                            dayElem.classList.add('booking-low');
                            dayElem.title = "1 booking";
                        }
                    }
                },
                onClose: function(selectedDates) {
                    if (selectedDates.length === 2) {
                        function formatLocalDate(date) {
                            let year = date.getFullYear();
                            let month = String(date.getMonth() + 1).padStart(2, '0');
                            let day = String(date.getDate()).padStart(2, '0');
                            return `${year}-${month}-${day}`;
                        }
                        document.getElementById("departure_date").value = formatLocalDate(selectedDates[0]);
                        document.getElementById("return_date").value = formatLocalDate(selectedDates[1]);
                        
                        checkAvailability();
                    }
                }
            });

            flatpickr("#start_time", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",          // 24-hour format sent to server: "15:00"
                altInput: true,              // Creates visible user-friendly input
                altFormat: "h:i K",          // 12-hour format shown to user: "3:00 PM"
                time_24hr: false
            });

            flatpickr("#end_time", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",          // 24-hour format sent to server: "15:00"
                altInput: true,              // Creates visible user-friendly input
                altFormat: "h:i K",          // 12-hour format shown to user: "3:00 PM"
                time_24hr: false
            });

            // Initial render
            renderCalendar();
        });
        </script>
    </body>
    </html>