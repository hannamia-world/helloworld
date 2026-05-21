<?php
require '../../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

include 'connection.php';
session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: ../../auth-login");
    exit;
}

$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$request_id) die("Invalid request ID");

$query = "SELECT v.*, 
    ve.vehicle_name, ve.plate_no, ve.capacity,
    d.full_name as driver_name, d.assignment as driver_office
FROM vehicle_requests v
LEFT JOIN vehicles ve ON v.vehicle_id = ve.id
LEFT JOIN drivers d ON v.driver_id = d.id
WHERE v.id = $request_id AND v.admin_approval = 'Approved'";

$result = mysqli_query($con, $query);
$request = mysqli_fetch_assoc($result);
if (!$request) die("Request not found or not yet approved");

$passengers = [];
if (!empty($request['passengers'])) {
    $passengers = array_filter(array_map('trim', preg_split('/[\n,]+/', $request['passengers'])));
}

$dep = date("F d", strtotime($request['departure_date']));
$ret = date("F d, Y", strtotime($request['return_date']));
$date_range = ($request['departure_date'] == $request['return_date']) 
    ? strtoupper($dep) 
    : strtoupper($dep) . " TO " . strtoupper($ret);

$recommended_by = "ATTY. RHEA MAY C. COMCOM";
$approved_by = "DIOMEDES M. PABLO";

$passenger_rows = '';
for ($i = 0; $i < 10; $i++) {
    $name = isset($passengers[$i]) ? htmlspecialchars($passengers[$i]) : '';
    $passenger_rows .= "
        <tr>
            <td style='width:4%;'></td>
            <td style='width:5%;'></td> /*depart time*/
            <td style='width:5%;'></td> /*arrival time*/
            <td style='width:18%;'></td> /*destination*/
            <td style='width:10%;'></td> /*distance*/
            <td style='width:8%;'></td> /*liters used*/
            <td style='width:22%; text-align:left; padding-left:4px;'>$name</td>
        </tr>";
}

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Trip Ticket #' . $request_id . '</title>

    <style>
        /* ============================================
           PAGE SETUP - Paper size and margins
           ============================================ */
        @page { 
            margin: 0mm;                    /* No default margins */
            size: 8.5in 13in portrait;       /* Long bond paper */
        }
        
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box;          /* Padding included in width */
        }
        
        body { 
            font-family: "Times New Roman", Times, serif; 
            font-size: 8pt; 
            line-height: 1.25; 
            color: #000;
            /* White space around the entire page */
            padding: 0.5in 0.0in 0.5in 0.5in !important;
        }
        
        /* Container to keep content from touching edges */
        .content-wrapper {
            width: 100%;
            max-width: 7.5in;
        }
        
        /* ============================================
           HEADER - Title and control number
           ============================================ */
        .header {
            text-align: center;
            margin-bottom: 4px;
        }
        .header h1 {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .control-box {
            text-align: right;               /* Control number on right */
            font-size: 9pt;
            margin-bottom: 12px;
            line-height: 1.5;
        }
        
        /* ============================================
           FORM FIELDS - Label + Data with underline
           ============================================
           
           Structure:
           .field-row (container)
             ├── .field-label (left side: "1 - Plate No.")
             └── .field-value (right side: "ABC-123" + line)
                   └── .field-line (the underline)
        */
        
        .field-row {
            margin: 6px 0;                   /* Space between each field */
            overflow: hidden;                /* Clear floats inside */
        }
        
        .field-label {
            float: left;                     /* Stick to left side */
            width: 200px;                    /* Fixed width for labels */
            font-size: 10pt;
            padding-top: 2px;
        }
        
        /* 
           .field-value = The data area on the right
           Uses "overflow: hidden" to fill remaining space next to float
        */
        .field-value {
            display: block;
            overflow: hidden;                /* Fills space next to label */
            font-size: 9pt;
            font-weight: bold;
            text-align: left;                /* Text starts from left */
            padding-left: 6px;               /* Small indent from label */
        }
        
        /*
           .field-line = The underline below the data
           Creates:  Data here
                    ____________
        */
         .field-line {
            display: block;
            border-bottom: 1px solid #000;
            height: 3px;           /* Space between text and line */
            margin-top: 2px;
            width: 80%;             /* ← Line only covers 80% of value area */
            margin-left: auto;      /* ← Center the shorter line */
            margin-right: 0;     /* ← Center the shorter line */
        }
        
        /* Multi-line version for longer text (Purpose of Travel) */
        .field-value-multi {
            display: block;
            overflow: hidden;
            font-size: 10.5pt;
            font-weight: bold;
            padding-left: 6px;
            line-height: 1.4;
        }
        .field-value-multi .field-line {
            margin-top: 4px;                 /* More space for multi-line */
        }
        
        /* ============================================
           SIGNATURES - Recommended by / Approved
           ============================================ */
        .signatures-row {
            margin: 15px 0;
            overflow: hidden;
        }
        .sig-left {
            float: left;
            width: 48%;
        }
        .sig-right {
            float: right;
            width: 48%;
        }
        .sig-label {
            font-size: 9pt;
            margin-bottom: 15px;
        }
        .sig-box {
            display: inline-block;
            text-align: center;
            width: 100%;
        }
        .sig-line {
            border-bottom: 1px solid #000;   /* ← Line below name */
            padding-bottom: 3px;              /* ← Space under name */
            font-size: 10pt;
            font-weight: bold;
            display: block;
        }
        .sig-title {
            font-size: 8pt;
            margin-top: 4px;                  /* ← Space above title */
            display: block;
        }
        
        /* ============================================
           FUEL SECTION - Multiple items with lines
           ============================================ */
        .fuel-section {
            margin: 10px 0;
        }
        .fuel-row {
            margin-bottom: 2px;
            overflow: hidden;
        }
        .fuel-label {
            float: left;
            font-size: 9.5pt;
            width: 320px;
        }
        .fuel-label-indent {
            float: left;
            font-size: 9.5pt;
            width: 320px;
            padding-left: 25px;              /* Indented sub-items */
        }
        .fuel-value {
            display: block;
            overflow: hidden;
            border-bottom: 1px solid #000;
            min-height: 16px;
            width: 60%;             /* ← Line only covers 80% of value area */
            margin-left: auto;      /* ← Center the shorter line */
            margin-right: 0;     /* ← Center the shorter line */
        }
        
        /* ============================================
           DRIVER CERTIFICATION
           ============================================ */
        .certify-text {
            font-size: 9.5pt;
            font-style: italic;
            font-weight: bold;
            text-align: center;
            margin: 10px 0;
        }
        .driver-sig {
            text-align: right;           /* Container right-aligned */
            margin: 6px 0 12px 0;
        }
        .driver-box {
            display: inline-block;       /* Wraps name + title together */
            text-align: center;          /* Centers content inside */
            width: 250px;                /* Fixed width */
        }
        .driver-line {
            border-bottom: 1px solid #000;   /* ← Line BELOW name */
            padding-bottom: 3px;              /* ← Space under name */
            font-size: 10.5pt;
            font-weight: bold;
            display: block;                    /* Full width of .driver-box */
        }
        .driver-title {
            font-size: 9pt;
            display: block;                    /* Full width of .driver-box */
            margin-top: 4px;                   /* ← Space above title */
        }
        
        /* ============================================
           PASSENGER TABLE
           ============================================ */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            table-layout: fixed;
        }
        th, td {
            border: 1px solid #000;
            padding: 3px 2px;
            text-align: center;
        }
        th {
            font-weight: bold;
            font-size: 8.5pt;
        }
        td {
            height: 22px;
        }
        
        /* ============================================
           REMARKS - Same style as form fields
           ============================================ */
        .remarks-row {
            margin: 6px 0;
            font-size: 10pt;
            font-weight: bold;
        }
        .remarks-line {
            display: block;
            border-bottom: 1px solid #000;
            width: 85%;
            margin-left: auto;
            margin-top: 2px;
            height: 3px;                    /* Space for writing */
        }
        
        /* ============================================
           UTILITY - Clear floated elements
           ============================================ */
        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
    </style>
    
</head>
<body>

<div class="content-wrapper">

    <!-- ========== HEADER ========== -->
    <div class="header">
        <h1>DRIVER\'S TRIP TICKET</h1>
    </div>
    
    <div class="control-box">
        Control No.: <b>2026-' . str_pad($request_id, 4, '0', STR_PAD_LEFT) . '</b><br>
        Date: <b>' . date("M d Y") . '</b>
    </div>

    <!-- ========== FORM FIELDS ==========
    
         Each field has:
         1. .field-label = The text on left ("1 - Plate No.")
         2. .field-value = The data + underline on right
         
         The <span class="field-line"></span> creates the underline
    -->
    
    <div class="field-row clearfix">
        <div class="field-label">1 - Plate No.</div>
        <div class="field-value">
            ' . htmlspecialchars($request['plate_no'] ?? 'N/A') . '
            <span class="field-line"></span>
        </div>
    </div>
    
    <div class="field-row clearfix">
        <div class="field-label">2 - Authorized Driver:</div>
        <div class="field-value">
            ' . htmlspecialchars($request['driver_name'] ?? 'N/A') . '
            <span class="field-line"></span>
        </div>
    </div>
    
    <div class="field-row clearfix">
        <div class="field-label">3 - Date:</div>
        <div class="field-value">
            ' . $date_range . '
            <span class="field-line"></span>
        </div>
    </div>
    
    <div class="field-row clearfix">
        <div class="field-label">4 - Destination:</div>
        <div class="field-value">
            ' . htmlspecialchars($request['destination'] ?? 'N/A') . '
            <span class="field-line"></span>
        </div>
    </div>
    
    <div class="field-row clearfix">
        <div class="field-label">5 - Purpose of Travel:</div>
        <div class="field-value-multi">
            ' . nl2br(htmlspecialchars($request['purpose'] ?? 'N/A')) . '
            <span class="field-line"></span>
        </div>
    </div>
    
    <div class="field-row clearfix">
        <div class="field-label">6 - Requesting Officer:</div>
        <div class="field-value">
            ' . htmlspecialchars($request['requesting_officer'] ?? 'N/A') . '
            <span class="field-line"></span>
        </div>
    </div>


    <!-- ========== SIGNATURES ========== -->
    <div class="signatures-row clearfix">
        <div class="sig-left">
            <div class="sig-label">RECOMMENDED BY:</div> <br>
            <div class="sig-box">
                <div class="sig-line">' . $recommended_by . '</div>
                <div class="sig-title">Chief, Admin Division</div>
            </div>
        </div>
        <div class="sig-right">
            <div class="sig-label" style="text-align: left;">APPROVED:</div> <br>
            <div class="sig-box">
                <div class="sig-line">' . $approved_by . '</div>
                <div class="sig-title">OIC, Assistant Regional Director for Management Services</div>
            </div>
        </div>
    </div>

    <!-- ========== FUEL SECTION ========== -->
    <div class="fuel-section">
        <div class="fuel-row clearfix">
            <div class="fuel-label">Time of Departure from Office/Garage</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label">Time of Arrival back to office/Garage</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label" style="font-weight:bold;">Gasoline, Gear and Lubricating oil used:</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">Balance in tank at the start of travel</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">Issued by office from stock</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">Add: Purchased during the trip</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent" style="font-weight:bold;">Total gasoline for use</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">Deduct: used during the trip</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">Balance in tank at the end of trip</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label">Gear oil purchased</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label">Lubricating or motor oil purchased</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label" style="font-weight:bold;">Speedometer reading:</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">At the end of the trip</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">At the beginning of the trip</div>
            <div class="fuel-value"></div>
        </div>
        <div class="fuel-row clearfix">
            <div class="fuel-label-indent">Total distance travelled</div>
            <div class="fuel-value"></div>
        </div>
    </div>

    <!-- ========== REMARKS ========== -->
    <div class="remarks-row">
        REMARKS: <span class="remarks-line"></span>
    </div>

    <!-- ========== DRIVER CERTIFY ========== -->
    <div class="certify-text">
        I HEREBY CERTIFY under oath that the statement made here are true and correct.
    </div>

    <br>

    <div class="driver-sig">
        <div class="driver-box">
            <div class="driver-line">' . htmlspecialchars($request['driver_name'] ?? 'N/A') . '</div>
            <div class="driver-title">Driver</div>
        </div>
    </div>

    <!-- ========== PASSENGER CERTIFY ========== -->
    <div class="passenger-certify">
        I/WE HEREBY CERTIFY that I/we used this vehicle on official business as stated above
    </div>

    <!-- ========== PASSENGER TABLE ========== -->
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width:10%;">Date</th>
                <th colspan="2" style="width:8%;">TIME</th>
                <th rowspan="2" style="width:30%;">Destination</th>
                <th rowspan="2" style="width:6.5%;">Distance<br>of Travel</th>
                <th rowspan="2" style="width:6.5%;">No. of<br>ltrs. Used</th>
                <th rowspan="2" style="width:30%;">Passengers<br>(Print Name)</th>
            </tr>
            <tr>
                <th style="width:10%;">Depart</th>
                <th style="width:10%;">Arrival</th>
            </tr>
        </thead>
        <tbody>
            ' . $passenger_rows . '
        </tbody>
    </table>

</div>

</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Times');
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);
$options->set('dpi', 96);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper([0, 0, 612, 936], 'portrait');
$dompdf->render();

$dompdf->stream('Trip_Ticket_' . $request_id . '.pdf', [
    'Attachment' => false
]);