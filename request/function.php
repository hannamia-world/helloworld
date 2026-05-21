<?php
date_default_timezone_set('Asia/Manila');
include 'connection.php';
session_start();

header('Content-Type: application/json');

/* ================================================= Building Maintenance ============================================================== */

/* ================= SAVE ================= */
if (isset($_POST['save_request'])) {

    // Get logged-in user
    $emp_id = $_SESSION["user"] ?? '';
    $main_db_name = 'db_travel';

    // Fetch user name
    $user_query = mysqli_query($con, "SELECT f_name, m_name, l_name 
                                      FROM {$main_db_name}.tbl_empdetails 
                                      WHERE emp_id = '$emp_id'");

    if ($user_query && mysqli_num_rows($user_query) > 0) {
        $user_data = mysqli_fetch_array($user_query, MYSQLI_NUM);
        $user_name = $user_data[0] . ' ' . $user_data[2];
    } else {
        $user_name = "Unknown User";
    }

    // ✅ Get form data
    $repair_id    = $_POST['repair_id'];
    $division_id  = $_POST['division_id'];
    $section_id = $_POST['section_id'];
    $complaint    = $_POST['complaint'];
    $job_location = $_POST['job_location'];

    $request_date = date('Y-m-d'); 
    $request_time = date('H:i:s');

    // ✅ FIXED QUERY (division_id column)
    $query = "INSERT INTO maintenance_requests 
    (user_name, emp_id, repair_id, division_id, section_id, status, request_date, request_time, complaint, job_location) 
    VALUES 
    ('$user_name', '$emp_id', '$repair_id', '$division_id', '$section_id', 'Pending', '$request_date', '$request_time', '$complaint', '$job_location')";

    if (mysqli_query($con, $query)) {
        header("Location: req-main.php?success=1");
        exit();
    } else {
        echo "Insert Error: " . mysqli_error($con);
        exit();
    }
}

/* ================= USER UPDATE ================= */
if (isset($_POST['update_request'])) {
    $id           = $_POST['id'];
    $repair_id    = $_POST['repair_id'];
    $division_id  = $_POST['division_id'];
    $section_id   = $_POST['section_id']; 
    $complaint    = $_POST['complaint'];
    $job_location = $_POST['job_location'];
    $status       = $_POST['status'];

    $query = "UPDATE maintenance_requests SET 
                repair_id='$repair_id',
                division_id='$division_id',
                section_id='$section_id', 
                complaint='$complaint',
                job_location='$job_location',
                status='$status'
              WHERE id='$id'";

    if (mysqli_query($con, $query)) {
        header("Location: req-main.php?updated=1");
        exit();
    } else {
        echo "Update Error: " . mysqli_error($con);
        exit();
    }
}

/* ================= ADMIN UPDATE ================= */
if (isset($_POST['update_request_admin'])) {
    $id             = $_POST['id'];
    $assigned_to    = $_POST['assigned_to'];
    $indoor_serial  = $_POST['indoor_serial'];
    $outdoor_serial = $_POST['outdoor_serial'];
    $model_no       = $_POST['model_no'];
    $status         = $_POST['status'];

    $query = "UPDATE maintenance_requests SET 
                assigned_to='$assigned_to',
                indoor_serial='$indoor_serial',
                outdoor_serial='$outdoor_serial',
                model_no='$model_no',
                status='$status'
              WHERE id='$id'";

    if (mysqli_query($con, $query)) {
        header("Location: req-main-up.php?updated=1");
        exit();
    } else {
        echo "Admin Update Error: " . mysqli_error($con);
        exit();
    }
}

/* ================= DELETE ================= */
if(isset($_POST['delete_request'])){
    $id = $_POST['id'];
    $query = "DELETE FROM maintenance_requests WHERE id='$id'";

    if(mysqli_query($con,$query)){
        echo "success";
    }else{
        echo "error";
    }
    exit();
}

/* ================================================= Government Transport Scheduler ============================================================== */

/* ================= AJAX: CHECK AVAILABILITY ================= */
if (isset($_GET['checkAvailability'])) {
    $vehicle_id = intval($_GET['vehicle_id'] ?? 0);
    $driver_id = intval($_GET['driver_id'] ?? 0);
    $departure = $_GET['departure'] ?? '';
    $return = $_GET['return'] ?? '';
    
    $response = ['available' => true, 'warnings' => []];
    
    // Check 1: Are there ANY bookings on these dates? (date-based warning only)
    $date_check = $con->prepare("SELECT COUNT(*) as booking_count FROM vehicle_requests 
                                  WHERE departure_date <= ? 
                                  AND return_date >= ?
                                  AND approval != 'Rejected'
                                  AND (admin_approval IS NULL OR admin_approval != 'Rejected')");
    $date_check->bind_param("ss", $return, $departure);
    $date_check->execute();
    $date_result = $date_check->get_result()->fetch_assoc();
    
    if ($date_result['booking_count'] > 0) {
        $response['warnings'][] = "There are " . $date_result['booking_count'] . " existing booking(s) on these dates. Please confirm vehicle and driver availability.";
    }
    
    // Check 2: Is vehicle active?
    $v_stmt = $con->prepare("SELECT status FROM vehicles WHERE id = ? AND status = 'Active'");
    $v_stmt->bind_param("i", $vehicle_id);
    $v_stmt->execute();
    $v_result = $v_stmt->get_result();
    
    if ($v_result->num_rows == 0) {
        echo json_encode(['available' => false, 'message' => 'Vehicle is not active or unavailable.']);
        exit();
    }
    
    // Check 3: Is THIS SPECIFIC vehicle already booked on overlapping dates? (HARD BLOCK)
    $v_busy = $con->prepare("SELECT id, requesting_officer, departure_date, return_date 
                              FROM vehicle_requests 
                              WHERE vehicle_id = ? 
                              AND departure_date <= ? 
                              AND return_date >= ? 
                              AND approval != 'Rejected'
                              AND (admin_approval IS NULL OR admin_approval != 'Rejected')");
    $v_busy->bind_param("iss", $vehicle_id, $return, $departure);
    $v_busy->execute();
    $v_busy_result = $v_busy->get_result();
    
    if ($v_busy_result->num_rows > 0) {
        $conflict = $v_busy_result->fetch_assoc();
        echo json_encode([
            'available' => false, 
            'message' => 'This vehicle is already assigned to another trip during these dates (Requested by: ' . ($conflict['requesting_officer'] ?? 'Unknown') . ').'
        ]);
        exit();
    }
    
    // Check 4: Is driver active?
    $d_stmt = $con->prepare("SELECT status FROM drivers WHERE id = ? AND status = 'Active'");
    $d_stmt->bind_param("i", $driver_id);
    $d_stmt->execute();
    $d_result = $d_stmt->get_result();
    
    if ($d_result->num_rows == 0) {
        echo json_encode(['available' => false, 'message' => 'Driver is not active or unavailable.']);
        exit();
    }
    
    // Check 5: Is THIS SPECIFIC driver already assigned on overlapping dates? (HARD BLOCK)
    $d_busy = $con->prepare("SELECT id, requesting_officer, departure_date, return_date 
                              FROM vehicle_requests 
                              WHERE driver_id = ? 
                              AND departure_date <= ? 
                              AND return_date >= ? 
                              AND approval != 'Rejected'
                              AND (admin_approval IS NULL OR admin_approval != 'Rejected')");
    $d_busy->bind_param("iss", $driver_id, $return, $departure);
    $d_busy->execute();
    $d_busy_result = $d_busy->get_result();
    
    if ($d_busy_result->num_rows > 0) {
        $conflict = $d_busy_result->fetch_assoc();
        echo json_encode([
            'available' => false, 
            'message' => 'This driver is already assigned to another trip during these dates (Requested by: ' . ($conflict['requesting_officer'] ?? 'Unknown') . ').'
        ]);
        exit();
    }
    
    echo json_encode($response);
    exit();
}

/* ================= SAVE ================= */
if (isset($_POST['submit'])) {
    // Get user info from db_travel
    $emp_id = $_SESSION["user"] ?? '';
    $main_db_name = 'db_travel';
    
    $user_query = mysqli_query($con, "SELECT f_name, m_name, l_name 
                                      FROM {$main_db_name}.tbl_empdetails 
                                      WHERE emp_id = '$emp_id'");
    
    if ($user_query && mysqli_num_rows($user_query) > 0) {
        $user_data = mysqli_fetch_array($user_query, MYSQLI_NUM);
        $requesting_officer = $user_data[0] . ' ' . $user_data[2];
    } else {
        $requesting_officer = "Unknown User";
    }
    
    // Get IDs from form
    $vehicle_id = intval($_POST['vehicleSelect'] ?? 0);
    $driver_id = intval($_POST['driverSelect'] ?? 0);
    
    // Fetch vehicle details
    $v_stmt = $con->prepare("SELECT vehicle_type, vehicle_name, plate_no, capacity 
                             FROM vehicles WHERE id = ? AND status = 'Active'");
    $v_stmt->bind_param("i", $vehicle_id);
    $v_stmt->execute();
    $v_result = $v_stmt->get_result();
    
    if (!($v_row = $v_result->fetch_assoc())) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid vehicle selected'];
        header("Location: req-gts.php");
        exit();
    }
    
    // Fetch driver details
    $d_stmt = $con->prepare("SELECT full_name, assignment 
                             FROM drivers WHERE id = ? AND status = 'Active'");
    $d_stmt->bind_param("i", $driver_id);
    $d_stmt->execute();
    $d_result = $d_stmt->get_result();
    
    if (!($d_row = $d_result->fetch_assoc())) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid driver selected'];
        header("Location: req-gts.php");
        exit();
    }
    
    // Get other form data
    $destination = $_POST['destination'] ?? '';
    $departure_date = $_POST['departure_date'] ?? '';
    $return_date = $_POST['return_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $purpose = $_POST['purpose'] ?? '';
    $passengers = $_POST['passengers'] ?? '';
    
    // ============================================
    // HYBRID CONFLICT CHECK - Date + Vehicle/Driver
    // ============================================
    
    // Layer 1: Check if dates have ANY existing bookings (warning/info only)
    $date_check = $con->prepare("SELECT departure_date, return_date, requesting_officer, approval, admin_approval 
                                  FROM vehicle_requests 
                                  WHERE departure_date <= ? 
                                  AND return_date >= ?
                                  AND approval != 'Rejected'
                                  AND (admin_approval IS NULL OR admin_approval != 'Rejected')
                                  ORDER BY departure_date");
    $date_check->bind_param("ss", $return_date, $departure_date);
    $date_check->execute();
    $date_result = $date_check->get_result();
    
    $hasDateConflict = false;
    $dateConflicts = [];
    
    while ($conflict = $date_result->fetch_assoc()) {
        $hasDateConflict = true;
        $dateConflicts[] = [
            'from' => date('M d, Y', strtotime($conflict['departure_date'])),
            'to' => date('M d, Y', strtotime($conflict['return_date'])),
            'by' => $conflict['requesting_officer'] ?? 'Unknown',
            'status' => $conflict['admin_approval'] === 'Approved' ? 'Fully Approved' : 
                       ($conflict['approval'] === 'Approved' ? 'Division Approved' : 'Pending')
        ];
    }
    
    // Layer 2: Check if SPECIFIC vehicle is already booked (hard block)
    $v_busy = $con->prepare("SELECT id, requesting_officer, departure_date, return_date 
                            FROM vehicle_requests 
                            WHERE vehicle_id = ? 
                            AND departure_date <= ? 
                            AND return_date >= ? 
                            AND approval != 'Rejected'
                            AND (admin_approval IS NULL OR admin_approval != 'Rejected')");
    $v_busy->bind_param("iss", $vehicle_id, $return_date, $departure_date);
    $v_busy->execute();
    $v_busy_result = $v_busy->get_result();
    
    if ($v_busy_result->num_rows > 0) {
        $conflict = $v_busy_result->fetch_assoc();
        $bookedFrom = date('M d, Y', strtotime($conflict['departure_date']));
        $bookedTo = date('M d, Y', strtotime($conflict['return_date']));
        
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => "VEHICLE UNAVAILABLE: This vehicle is already assigned from $bookedFrom to $bookedTo (Requested by: " . ($conflict['requesting_officer'] ?? 'Unknown') . "). Please select a different vehicle or dates."
        ];
        header("Location: req-gts.php");
        exit();
    }
    
    // Layer 3: Check if SPECIFIC driver is already assigned (hard block)
    $d_busy = $con->prepare("SELECT id, requesting_officer, departure_date, return_date 
                            FROM vehicle_requests 
                            WHERE driver_id = ? 
                            AND departure_date <= ? 
                            AND return_date >= ? 
                            AND approval != 'Rejected'
                            AND (admin_approval IS NULL OR admin_approval != 'Rejected')");
    $d_busy->bind_param("iss", $driver_id, $return_date, $departure_date);
    $d_busy->execute();
    $d_busy_result = $d_busy->get_result();
    
    if ($d_busy_result->num_rows > 0) {
        $conflict = $d_busy_result->fetch_assoc();
        $bookedFrom = date('M d, Y', strtotime($conflict['departure_date']));
        $bookedTo = date('M d, Y', strtotime($conflict['return_date']));
        
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => "DRIVER UNAVAILABLE: This driver is already assigned from $bookedFrom to $bookedTo (Requested by: " . ($conflict['requesting_officer'] ?? 'Unknown') . "). Please select a different driver or dates."
        ];
        header("Location: req-gts.php");
        exit();
    }
    
    // If we get here: dates have bookings but our vehicle/driver are free
    // Show info message about existing bookings but allow proceed
    $infoMessage = '';
    if ($hasDateConflict && !empty($dateConflicts)) {
        $conflictList = array_map(function($c) {
            return "{$c['from']} - {$c['to']} ({$c['status']})";
        }, $dateConflicts);
        $infoMessage = "Note: There are existing bookings on these dates: " . implode(', ', $conflictList) . ". Your selected vehicle and driver are available.";
    }

    // Build INSERT query (clean version without redundant columns)
    $columns = "requesting_officer, vehicle_id, driver_id, destination, 
                departure_date, return_date, start_time, end_time, purpose, status, passengers";
    
    $values = "'$requesting_officer', '$vehicle_id', '$driver_id', '$destination',
               '$departure_date', '$return_date', '$start_time', '$end_time', '$purpose', 'In Use', '$passengers'";

    // Add approval column if exists
    $checkApproval = mysqli_query($con, "SHOW COLUMNS FROM vehicle_requests LIKE 'approval'");
    if(mysqli_num_rows($checkApproval) > 0){
        $columns .= ", approval";
        $values .= ", 'Pending'";
    }

    $query = "INSERT INTO vehicle_requests ($columns) VALUES ($values)";

    if (mysqli_query($con, $query)) {
        $successMsg = 'Vehicle request submitted successfully!';
        if ($infoMessage) {
            $successMsg .= ' ' . $infoMessage;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => $successMsg];
        header("Location: req-gts.php");
        exit();
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Insert Error: ' . mysqli_error($con)];
        header("Location: req-gts.php");
        exit();
    }
}

/* ================= DIVISION APPROVE ================= */
if (isset($_POST['approve'])) {
    $id = $_POST['id'];
    mysqli_query($con, "UPDATE vehicle_requests SET approval='Approved' WHERE id='$id'");
    header("Location: req-gts-div.php");
    exit();
}

/* ================= DIVISION REJECT ================= */
if (isset($_POST['reject'])) {
    $id = $_POST['id'];
    mysqli_query($con, "UPDATE vehicle_requests SET approval='Rejected' WHERE id='$id'");
    header("Location: req-gts-div.php");
    exit();
}

/* ================= ADMIN FINAL APPROVAL ================= */
if (isset($_POST['updateAdminApproval'])) {
    $id = mysqli_real_escape_string($con, $_POST['id']);
    $admin_approval = mysqli_real_escape_string($con, $_POST['admin_approval']);
    $rejection_reason = isset($_POST['rejection_reason']) ? mysqli_real_escape_string($con, $_POST['rejection_reason']) : '';
    
    $approved_by = $_SESSION['username'] ?? 'Noria Mamaton';
    
    // Handle file upload for approved requests
    $file_path = '';
    if ($admin_approval == 'Approved' && isset($_FILES['trip_ticket_file']) && $_FILES['trip_ticket_file']['error'] == 0) {
        $upload_dir = 'uploads/trip_tickets/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['trip_ticket_file']['name'], PATHINFO_EXTENSION));
        $file_name = 'TT_' . $id . '_' . time() . '.' . $file_ext;
        $target_path = $upload_dir . $file_name;
        
        $allowed_types = ['pdf', 'jpg', 'jpeg', 'png'];
        if (in_array($file_ext, $allowed_types)) {
            if (move_uploaded_file($_FILES['trip_ticket_file']['tmp_name'], $target_path)) {
                $file_path = $target_path;
            } else {
                echo "<script>alert('File upload failed.'); window.history.back();</script>";
                exit();
            }
        } else {
            echo "<script>alert('Invalid file type.'); window.history.back();</script>";
            exit();
        }
    }
    
    if ($admin_approval == 'Approved') {
        $query = "UPDATE vehicle_requests 
                SET admin_approval = 'Approved', 
                    status = 'Approved - Trip Ticket Issued'";
        
        // Add optional columns if they exist
        $checkCol = mysqli_query($con, "SHOW COLUMNS FROM vehicle_requests LIKE 'admin_approved_by'");
        if(mysqli_num_rows($checkCol) > 0){
            $query .= ", admin_approved_by = '$approved_by'";
        }
        
        $checkCol = mysqli_query($con, "SHOW COLUMNS FROM vehicle_requests LIKE 'admin_approved_at'");
        if(mysqli_num_rows($checkCol) > 0){
            $query .= ", admin_approved_at = NOW()";
        }
        
        if (!empty($file_path)) {
            $query .= ", trip_ticket_file = '$file_path'";
        }
        
        $query .= " WHERE id = '$id'";
        
    } else {
        $query = "UPDATE vehicle_requests 
                SET admin_approval = 'Rejected',
                    status = 'Rejected by Admin'";
        
        $checkCol = mysqli_query($con, "SHOW COLUMNS FROM vehicle_requests LIKE 'admin_rejection_reason'");
        if(mysqli_num_rows($checkCol) > 0){
            $query .= ", admin_rejection_reason = '$rejection_reason'";
        }
        
        $checkCol = mysqli_query($con, "SHOW COLUMNS FROM vehicle_requests LIKE 'admin_rejected_by'");
        if(mysqli_num_rows($checkCol) > 0){
            $query .= ", admin_rejected_by = '$approved_by'";
        }
        
        $checkCol = mysqli_query($con, "SHOW COLUMNS FROM vehicle_requests LIKE 'admin_rejected_at'");
        if(mysqli_num_rows($checkCol) > 0){
            $query .= ", admin_rejected_at = NOW()";
        }
        
        $query .= " WHERE id = '$id'";
    }
    
    if (mysqli_query($con, $query)) {
        header("Location: req-gts-up.php?success=1");
        exit();
    } else {
        echo "Error: " . mysqli_error($con);
        exit();
    }
}

/* ================= GET HISTORY FOR AJAX ================= */
if (isset($_GET['getHistory'])) {
    $query = "SELECT * FROM vehicle_requests  
              WHERE approval IS NOT NULL 
              AND approval != 'Pending'
              ORDER BY id DESC";

    $result = mysqli_query($con, $query);
    $data = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}





/* ================= FALLBACK ================= */
header("Location: req-main.php");
exit();
?>