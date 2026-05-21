<?php
    date_default_timezone_set('Asia/Manila');

    session_start();

    // Check login from main system
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        header("Location: ../../auth-login");
        exit;
    }

    $username = $_SESSION["user"] ?? '';  // Employee ID from main system
    $usertype = $_SESSION["utype"] ?? ''; // User type from main system (fallback)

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

    // 1. Check if user exists in tbl_request_users
    $role_query = mysqli_query($con, 
        "SELECT gsrs_role, division_id 
        FROM tbl_request_users 
        WHERE emp_id = '$username' AND is_active = 1"
    );
    $role_data = mysqli_fetch_assoc($role_query);

    if ($role_data) {
        // User found in request_users table - use assigned role
        $gsrs_role = $role_data['gsrs_role'];
        $user_division = $role_data['division_id'];
    } else {
        // Fallback: Check main system usertype for backward compatibility
        $admin_types = ['AsecFO', 'UsecFO', 'Admin', 'admin', 'S. Admin'];
        $division_types = ['D. Chief', 'Deputy', 'Division', 'division', 'OIC', 'oic'];
        
        if (in_array($usertype, $admin_types)) {
            $gsrs_role = 'System Admin';
            $user_division = null;
        } elseif (in_array($usertype, $division_types)) {
            $gsrs_role = 'Division Approver';
            $user_division = null; // Can't determine division from main system alone
        } else {
            // Regular user - no special access
            $gsrs_role = 'User';
            $user_division = null;
        }
    }

    // Store in session for use across pages
    $_SESSION['gsrs_role'] = $gsrs_role;
    $_SESSION['user_division'] = $user_division;

    // Set visibility flags
    $is_admin = ($gsrs_role === 'System Admin');
    $is_division = ($gsrs_role === 'Division Approver');

    $show_admin_cards = $is_admin;
    $show_division_card = $is_division;

    // ============================================
    // DATA FOR CALENDAR - ALL SUBMITTED REQUESTS
    // ============================================
    $calendar_events = [];

// Get vehicle requests with JOIN to vehicles table - MATCH req-gts.php logic
$vehicle_query = mysqli_query($con, "SELECT v.id, v.destination, v.departure_date, v.return_date, 
                                    v.status, v.requesting_officer, v.approval, v.admin_approval,
                                    ve.vehicle_name as vehicleSelect
                                    FROM vehicle_requests v
                                    LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
                                    WHERE v.approval != 'Rejected' 
                                    AND (v.admin_approval IS NULL OR v.admin_approval != 'Rejected')
                                    AND v.departure_date IS NOT NULL");
while($row = mysqli_fetch_assoc($vehicle_query)) {
    $calendar_events[] = [
        'id' => 'V' . $row['id'],
        'title' => '🚗 ' . $row['vehicleSelect'] . ' to ' . $row['destination'],
        'date' => $row['departure_date'],
        'end_date' => $row['return_date'],
        'status' => $row['status'],
        'approval' => $row['approval'],
        'admin_approval' => $row['admin_approval'],
        'type' => 'vehicle',
        'requestor' => $row['requesting_officer']
    ];
}

// Sort events by date
usort($calendar_events, function($a, $b) {
    return strtotime($a['date']) - strtotime($b['date']);
});

$calendar_json = json_encode($calendar_events);

    // ============================================
    // DATA FOR PIE CHART - COMPLETED MAINTENANCE
    // ============================================
    $pie_data = [];
    $pie_labels = [];
    $pie_colors = [];

    // Get count of completed maintenance by repair type
    $completed_query = mysqli_query($con, "SELECT r.repair_name as repair_type, COUNT(*) as count 
                                           FROM maintenance_requests m
                                           LEFT JOIN tbl_repair_types r ON m.repair_id = r.repair_id
                                           WHERE m.status = 'Completed' OR m.status = 'Done' OR m.status = 'Finished'
                                           GROUP BY r.repair_name 
                                           ORDER BY count DESC");

    $color_palette = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#00C851', '#C9CBCF'];
    $color_index = 0;

    while($row = mysqli_fetch_assoc($completed_query)) {
        $pie_labels[] = $row['repair_type'];
        $pie_data[] = $row['count'];
        $pie_colors[] = $color_palette[$color_index % count($color_palette)];
        $color_index++;
    }

    $pie_labels_json = json_encode($pie_labels);
    $pie_data_json = json_encode($pie_data);
    $pie_colors_json = json_encode($pie_colors);
?>
<!doctype html>
<html lang="en">

    <?php include "assets/layout/header.php"?>

    <!-- Chart.js for Pie Chart -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* ============================================
           SIMPLE CALENDAR STYLES (Matching req-dash.php)
           ============================================ */

        /* Calendar Card Styles */
        .calendar-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #e0e0e0;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .calendar-title {
            font-size: 18px;
            font-weight: 600;
            color: #2d3436;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .calendar-nav {
            display: flex;
            gap: 10px;
        }

        .calendar-nav button {
            background: #4a9dae;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .calendar-nav button:hover {
            background: #2c7080;
            transform: scale(1.05);
        }

        .calendar-legend {
            display: flex;
            gap: 15px;
            font-size: 12px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .legend-maintenance { background: #ff6b6b; }
        .legend-vehicle { background: #4ecdc4; }

        /* Simple Calendar Grid */
        .simple-calendar {
            width: 100%;
            background: #ffffff;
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

        .calendar-dates .calendar-day {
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
            background: #f3f4f6;
            color: #374151;
        }

        .calendar-dates .calendar-day:hover {
            background: #4a9dae;
            color: white;
            transform: scale(1.1);
        }

        .calendar-dates .calendar-day.other-month {
            color: #9ca3af;
            background: #f9fafb;
        }

        .calendar-dates .calendar-day.has-maintenance {
            background: #fef3c7;
            color: #92400e;
            border: 2px solid #f59e0b;
        }

        .calendar-dates .calendar-day.has-vehicle {
            background: #dbeafe;
            color: #1e40af;
            border: 2px solid #3b82f6;
        }

        .calendar-dates .calendar-day.has-both {
            background: linear-gradient(135deg, #fef3c7 50%, #dbeafe 50%);
            color: #1f2937;
            border: 2px solid #8b5cf6;
        }

        .calendar-dates .calendar-day.today {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #10b981;
            font-weight: 700;
        }

        .event-indicator {
            position: absolute;
            bottom: 3px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 2px;
        }

        .event-dot {
            width: 5px;
            height: 5px;
            border-radius: 50%;
        }

        .event-dot.maintenance { background: #f59e0b; }
        .event-dot.vehicle { background: #3b82f6; }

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
            backdrop-filter: blur(4px);
        }

        .calendar-tooltip.visible {
            opacity: 1;
        }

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

        .calendar-tooltip .tooltip-label {
            color: #9ca3af;
        }

        .calendar-tooltip .tooltip-value {
            font-weight: 600;
        }

        /* Pie Chart Card Styles */
        .chart-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #e0e0e0;
            display: flex;
            flex-direction: column;
        }

        .chart-header {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 600;
            color: #2d3436;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .stats-summary {
            margin-top: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            text-align: center;
        }

        .stats-number {
            font-size: 24px;
            font-weight: 700;
            color: #00b894;
        }

        .stats-label {
            font-size: 12px;
            color: #636e72;
        }

        /* Updated Grid Layout */
        .dashboard-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-layout {
                grid-template-columns: 1fr;
            }
        }

        /* Calendar Legend */
        .calendar-legend-bottom {
            margin-top: 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }

        .calendar-legend-bottom span {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .legend-available { background: #f3f4f6; color: #374151; }
        .legend-maintenance-day { background: #fef3c7; color: #92400e; }
        .legend-vehicle-day { background: #dbeafe; color: #1e40af; }
        .legend-today { background: #d1fae5; color: #065f46; }


        /* Updated Calendar Status Colors - Matching req-gts.php */
        .calendar-dates .calendar-day.has-pending {
            background: #fef3c7;
            color: #92400e;
            border: 2px solid #f59e0b;
        }

        .calendar-dates .calendar-day.has-division {
            background: #dbeafe;
            color: #1e40af;
            border: 2px solid #3b82f6;
        }

        .calendar-dates .calendar-day.has-approved {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #10b981;
        }

        .calendar-dates .calendar-day.has-inuse {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #dc2626;
            font-weight: 700;
        }

        .calendar-dates .calendar-day.has-completed {
            background: #f3f4f6;
            color: #6b7280;
            border: 2px solid #9ca3af;
        }

        /* Update legend */
        .calendar-legend-bottom {
            margin-top: 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }

        .calendar-legend-bottom span {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .legend-pending { background: #fef3c7; color: #92400e; }
        .legend-division { background: #dbeafe; color: #1e40af; }
        .legend-approved { background: #d1fae5; color: #065f46; }
        .legend-inuse { background: #fee2e2; color: #991b1b; }
        .legend-completed { background: #f3f4f6; color: #6b7280; }
        .legend-today { background: #d1fae5; color: #065f46; }


    </style>

    <section class="welcome-section">
        <div class="container">
            <h1 class="welcome-text">Welcome! <?php echo htmlspecialchars($fullname); ?></h1>
            <p style="color: rgba(255,255,255,0.8); font-size: 14px; margin-top: 5px;">
                Government Service Request System • <?php echo date('F d, Y'); ?>
                <?php if ($is_admin): ?>
                    <span style="background: #e74c3c; color: white; padding: 2px 10px; border-radius: 12px; font-size: 11px; margin-left: 10px;">System Admin</span>
                <?php elseif ($is_division): ?>
                    <span style="background: #4a9dae; color: white; padding: 2px 10px; border-radius: 12px; font-size: 11px; margin-left: 10px;">Division Approver</span>
                <?php endif; ?>
            </p>
        </div>
    </section>

    <main class="main-content">
        <div class="container">
            <!-- Service Request Cards -->
            <div class="cards-grid">

                <!-- ============================================
                     CARD 1: Building Maintenance Work (ALL USERS)
                     ============================================ -->
                <a href="req-main.php" class="card-link">
                    <div class="card">
                        <h3 class="card-title">Building<br>Maintenance Work</h3>
                        <div class="card-icon">
                            <svg width="100" height="80" viewBox="0 0 100 80">
                                <circle cx="50" cy="20" r="8" fill="#ff6b6b" />
                                <rect x="45" y="30" width="10" height="15" fill="#4ecdc4" />
                                <circle cx="30" cy="35" r="6" fill="#ffe66d" />
                                <rect x="26" y="42" width="8" height="12" fill="#95e1d3" />
                                <circle cx="70" cy="35" r="6" fill="#a8e6cf" />
                                <rect x="66" y="42" width="8" height="12" fill="#ffd3b6" />
                                <circle cx="40" cy="55" r="5" fill="#ffaaa5" />
                                <rect x="37" y="61" width="6" height="10" fill="#ff8b94" />
                            </svg>
                        </div>
                    </div>
                </a>

                <!-- ============================================
                     CARD 2: Government Transport Scheduler (ALL USERS)
                     ============================================ -->
                <a href="req-gts.php" class="card-link">
                    <div class="card">
                        <h3 class="card-title">Government Transport Scheduler</h3>
                        <div class="card-icon">
                            <svg width="120" height="80" viewBox="0 0 120 80">
                                <g transform="translate(20, 10)">
                                    <circle cx="15" cy="15" r="7" fill="#6c5ce7" />
                                    <rect x="11" y="23" width="8" height="12" fill="#a29bfe" />
                                    <line x1="19" y1="28" x2="30" y2="28" stroke="#6c5ce7" stroke-width="2" />
                                </g>
                                <g transform="translate(45, 10)">
                                    <circle cx="15" cy="15" r="7" fill="#00b894" />
                                    <rect x="11" y="23" width="8" height="12" fill="#55efc4" />
                                    <line x1="19" y1="28" x2="30" y2="28" stroke="#00b894" stroke-width="2" />
                                </g>
                                <g transform="translate(70, 10)">
                                    <circle cx="15" cy="15" r="7" fill="#fdcb6e" />
                                    <rect x="11" y="23" width="8" height="12" fill="#ffeaa7" />
                                </g>
                            </svg>
                        </div>
                    </div>
                </a>

                <?php if ($show_admin_cards): ?>
                    <!-- CARD 3: Building Services Request (ADMIN ONLY) -->
                    <a href="req-main-up.php" class="card-link">
                        <div class="card">
                            <span class="access-badge admin-badge">ADMIN</span>
                            <h3 class="card-title">Building Services<br>Request</h3>
                            <div class="card-icon">
                                <svg width="100" height="80" viewBox="0 0 100 80">
                                    <rect x="25" y="15" width="50" height="50" rx="6" fill="#74b9ff" />
                                    <rect x="35" y="25" width="30" height="6" fill="#ffffff" />
                                    <rect x="35" y="35" width="30" height="6" fill="#ffffff" />
                                    <rect x="35" y="45" width="20" height="6" fill="#ffffff" />
                                </svg>
                            </div>
                        </div>
                    </a>

                    <!-- CARD 4: Government Vehicle Request (ADMIN ONLY) -->
                    <a href="req-gts-up.php" class="card-link">
                        <div class="card">
                            <span class="access-badge admin-badge">ADMIN</span>
                            <h3 class="card-title">Government Vehicle<br>Request</h3>
                            <div class="card-icon">
                                <svg width="100" height="80" viewBox="0 0 100 80">
                                    <rect x="20" y="30" width="60" height="30" rx="5" fill="#fd79a8" />
                                    <circle cx="30" cy="60" r="8" fill="#2d3436" />
                                    <circle cx="70" cy="60" r="8" fill="#2d3436" />
                                    <rect x="25" y="35" width="20" height="15" fill="#dfe6e9" />
                                </svg>
                            </div>
                        </div>
                    </a>
                    <?php endif; ?>

                    <?php if ($show_division_card): ?>
                    <!-- CARD 5: Division Approval Request (DIVISION ONLY) -->
                    <a href="req-gts-div.php" class="card-link">
                        <div class="card" style="border: 2px solid #4a9dae;">
                            <span class="access-badge division-badge">DIVISION</span>
                            <h3 class="card-title">Division Approval<br>Request</h3>
                            <div class="card-icon">
                                <svg width="100" height="80" viewBox="0 0 100 80">
                                    <circle cx="50" cy="40" r="25" fill="#4a9dae" />
                                    <path d="M35 40 L45 50 L65 30" stroke="white" stroke-width="5" fill="none"/>
                                </svg>
                            </div>
                        </div>
                    </a>
<?php endif; ?>

            </div>

            <!-- Analytics Section: Calendar & Pie Chart -->
            <div class="dashboard-layout">
                <!-- Calendar Card -->
                <div class="calendar-card">
                    <div class="calendar-header">
                        <div class="calendar-title">
                            📅
                        </div>
                        <div class="calendar-nav">
                            <button onclick="prevMonth()">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <h4 id="calendar-month" style="margin: 0; font-size: 16px; color: #374151;"></h4>
                            <button onclick="nextMonth()">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                        <div class="calendar-legend">
                            <div class="legend-item">
                                <div class="legend-dot legend-maintenance"></div>
                                <span>Maintenance</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-dot legend-vehicle"></div>
                                <span>Vehicle</span>
                            </div>
                        </div>
                    </div>

                    <div class="simple-calendar">
                        <div class="calendar-days">
                            <div>Sun</div>
                            <div>Mon</div>
                            <div>Tue</div>
                            <div>Wed</div>
                            <div>Thu</div>
                            <div>Fri</div>
                            <div>Sat</div>
                        </div>
                        <div id="calendar-dates" class="calendar-dates"></div>
                    </div>

                    <div class="calendar-legend-bottom">
                        <span class="legend-pending"><i class="fas fa-clock" style="font-size: 10px;"></i> Waiting for Approval</span>
                        <span class="legend-division"><i class="fas fa-check" style="font-size: 10px;"></i> Division Approved</span>
                        <span class="legend-approved"><i class="fas fa-check-double" style="font-size: 10px;"></i> Fully Approved</span>
                        <span class="legend-inuse"><i class="fas fa-car" style="font-size: 10px;"></i> In Use</span>
                        <span class="legend-completed"><i class="fas fa-check-circle" style="font-size: 10px;"></i> Completed</span>
                        <span class="legend-today"><i class="fas fa-star" style="font-size: 10px;"></i> Today</span>
                    </div>
                </div>

                <!-- Pie Chart Card -->
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">
                            📊 Completed Maintenance
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="maintenancePieChart"></canvas>
                    </div>
                    <div class="stats-summary">
                        <div class="stats-number"><?php echo array_sum($pie_data); ?></div>
                        <div class="stats-label">Total Completed Requests</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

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

    <!-- Tooltip Element -->
    <div id="calendarTooltip" class="calendar-tooltip"></div>

    <script>
        // Calendar Data from PHP
        const calendarEvents = <?php echo $calendar_json; ?>;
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
            const prevLastDate = new Date(year, month, 0).getDate();

            // Month display
            monthDisplay.innerText = currentDate.toLocaleString("default", {
                month: "long",
                year: "numeric"
            });

            // Previous month days (empty slots)
            for (let i = 0; i < firstDay; i++) {
                const dayDiv = document.createElement("div");
                dayDiv.className = "calendar-day other-month";
                dayDiv.innerText = prevLastDate - firstDay + i + 1;
                datesContainer.appendChild(dayDiv);
            }

            // Current month days
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            for (let day = 1; day <= lastDate; day++) {
                const fullDateStr = `${year}-${String(month + 1).padStart(2,"0")}-${String(day).padStart(2,"0")}`;
                const currentDayDate = new Date(fullDateStr + "T12:00:00");

                const dayDiv = document.createElement("div");
                dayDiv.className = "calendar-day";
                dayDiv.innerText = day;

                // Check if today
                if (year === today.getFullYear() && 
                    month === today.getMonth() && 
                    day === today.getDate()) {
                    dayDiv.classList.add("today");
                }

                // Find events for this day
                const dayEvents = calendarEvents.filter(event => {
                    const eventStart = new Date(event.date);
                    const eventEnd = event.end_date ? new Date(event.end_date) : eventStart;
                    eventStart.setHours(0, 0, 0, 0);
                    eventEnd.setHours(23, 59, 59, 999);
                    return currentDayDate >= eventStart && currentDayDate <= eventEnd;
                });

                if (dayEvents.length > 0) {
                    // Determine status based on req-gts.php logic
                    const booking = dayEvents[0];
                    const depDate = new Date(booking.date + 'T00:00:00');
                    const retDate = booking.end_date ? new Date(booking.end_date + 'T23:59:59') : depDate;
                    
                    let statusClass = "";
                    let statusLabel = "";
                    let statusColor = "";

                    if (booking.approval === 'Pending') {
                        statusClass = "has-pending";
                        statusLabel = "Waiting for Approval";
                        statusColor = "#f59e0b";
                    } else if (booking.approval === 'Approved' && !booking.admin_approval) {
                        statusClass = "has-division";
                        statusLabel = "Division Approved";
                        statusColor = "#3b82f6";
                    } else if (booking.admin_approval === 'Approved') {
                        if (today >= depDate && today <= retDate) {
                            statusClass = "has-inuse";
                            statusLabel = "In Use";
                            statusColor = "#dc2626";
                        } else if (today > retDate) {
                            statusClass = "has-completed";
                            statusLabel = "Completed";
                            statusColor = "#6b7280";
                        } else {
                            statusClass = "has-approved";
                            statusLabel = "Fully Approved";
                            statusColor = "#10b981";
                        }
                    }

                    dayDiv.classList.add(statusClass);

                    // Add event indicators
                    const indicator = document.createElement("div");
                    indicator.className = "event-indicator";

                    dayEvents.slice(0, 3).forEach(event => {
                        const dot = document.createElement("div");
                        dot.className = "event-dot vehicle";
                        dot.style.background = statusColor;
                        indicator.appendChild(dot);
                    });

                    if (dayEvents.length > 3) {
                        const more = document.createElement("span");
                        more.style.cssText = "font-size: 8px; color: #666;";
                        more.innerText = "+";
                        indicator.appendChild(more);
                    }

                    dayDiv.appendChild(indicator);

                    // Tooltip content
                    let tooltipContent = `<div class="tooltip-header">${fullDateStr}</div>`;
                    dayEvents.forEach(event => {
                        const dep = new Date(event.date);
                        const ret = event.end_date ? new Date(event.end_date) : dep;
                        let evtStatus = "";
                        let evtColor = "";

                        if (event.approval === 'Pending') {
                            evtStatus = "Waiting for Approval";
                            evtColor = "#f59e0b";
                        } else if (event.approval === 'Approved' && !event.admin_approval) {
                            evtStatus = "Division Approved";
                            evtColor = "#3b82f6";
                        } else if (event.admin_approval === 'Approved') {
                            if (today >= dep && today <= ret) {
                                evtStatus = "In Use";
                                evtColor = "#dc2626";
                            } else if (today > ret) {
                                evtStatus = "Completed";
                                evtColor = "#6b7280";
                            } else {
                                evtStatus = "Fully Approved";
                                evtColor = "#10b981";
                            }
                        }

                        tooltipContent += `
                            <div style="margin: 6px 0; padding: 6px; background: rgba(255,255,255,0.1); border-radius: 4px;">
                                <div style="font-weight: 600;">🚗 ${event.title}</div>
                                <div style="font-size: 11px; color: #9ca3af;">Status: <span style="color: ${evtColor}; font-weight: 600;">${evtStatus}</span></div>
                                ${event.requestor ? `<div style="font-size: 11px; color: #9ca3af;">👤 ${event.requestor}</div>` : ''}
                            </div>
                        `;
                    });

                    dayDiv.addEventListener('mouseenter', (e) => showTooltip(e, tooltipContent));
                    dayDiv.addEventListener('mouseleave', hideTooltip);
                    dayDiv.addEventListener('mousemove', moveTooltip);
                }

                datesContainer.appendChild(dayDiv);
            }

            // Next month days to fill grid
            const totalSlots = firstDay + lastDate;
            const nextMonthDays = 42 - totalSlots;

            for (let i = 1; i <= nextMonthDays; i++) {
                const dayDiv = document.createElement("div");
                dayDiv.className = "calendar-day other-month";
                dayDiv.innerText = i;
                datesContainer.appendChild(dayDiv);
            }
        }

        function prevMonth() {
            currentDate.setMonth(currentDate.getMonth() - 1);
            renderCalendar();
        }

        function nextMonth() {
            currentDate.setMonth(currentDate.getMonth() + 1);
            renderCalendar();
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

        // Initial render
        document.addEventListener('DOMContentLoaded', function() {
            renderCalendar();
        });
    </script>
</body>
</html>