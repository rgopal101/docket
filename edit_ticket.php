<?php 

include('inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
if ($ttl->check_user() == false) {
    header("location:index.php");
    exit;
}

if (!isset($_SESSION)) session_start();

/**
 * Get current logged-in user ID from session.
 * NOTE: if your session key is different, adjust this line accordingly.
 * Common ones: $_SESSION['id'] or $_SESSION['user_id']
 */
$current_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// Default office / currency
$office           = null;
$office_currency_symbol = '₹';
$office_currency_code   = 'INR';

if ($current_user_id > 0) {
    // Get user's office_id
    $user_row = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT office_id FROM tbl_user WHERE id=" . $current_user_id)
    );

    if (!empty($user_row['office_id'])) {
        $office_id = (int)$user_row['office_id'];

        // Load office details
        $office = mysqli_fetch_assoc(
            mysqli_query(
                $conn,
                "SELECT * FROM tbl_office WHERE id=" . $office_id . " AND is_active='1'"
            )
        );

        if ($office) {
            if (!empty($office['currency_symbol'])) {
                $office_currency_symbol = $office['currency_symbol'];
            }
            if (!empty($office['currency_code'])) {
                $office_currency_code = $office['currency_code'];
            }
        }
    }
}

if (!isset($_REQUEST['docket_id'])) {
    header("location:search_ticket.php");
    exit;
}

$docket_id = base64_decode($_REQUEST['docket_id']);
$data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tbl_ticket WHERE id='" . $docket_id . "'"));

// Load saved itinerary (if any) for this ticket
$itinerary_row = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT * FROM tbl_ticket_itinerary WHERE docket_id=".(int)$data['id']." LIMIT 1"
    )
);

$existing_itinerary_type = $itinerary_row['itinerary_type'] ?? '';
$existing_itinerary_json = $itinerary_row['itinerary_json'] ?? '';
$existing_itinerary_html = $itinerary_row['itinerary_html'] ?? '';

/* --- Payment aggregates from tbl_ticket_payment --- */
$total_paid = 0.0;
$current_payment_status = 'pending';

$payAgg = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(amount),0) AS total_paid
     FROM tbl_ticket_payment
     WHERE docket_id = " . (int)$data['id']
);
if ($payAgg && mysqli_num_rows($payAgg) > 0) {
    $aggRow     = mysqli_fetch_assoc($payAgg);
    $total_paid = isset($aggRow['total_paid']) ? (float)$aggRow['total_paid'] : 0.0;
}

$payLast = mysqli_query(
    $conn,
    "SELECT status 
     FROM tbl_ticket_payment
     WHERE docket_id = " . (int)$data['id'] . "
     ORDER BY id DESC LIMIT 1"
);
if ($payLast && mysqli_num_rows($payLast) > 0) {
    $lastRow = mysqli_fetch_assoc($payLast);
    if (!empty($lastRow['status'])) {
        $current_payment_status = $lastRow['status'];
    }
}

$ttl->head_inner("Edit Ticket - " . $data['id']);

?>
<style>
:root{ --primary:#0d6efd; --gray:#f8f9fa; }
body{ background: var(--gray); }
.wizard-card{ max-width:1400px; margin:auto; background:#fff; border-radius:1rem; box-shadow:0 8px 30px rgba(0,0,0,.05); }
.step{ display:none; }
.step.active{ display:block; animation:fadeIn .35s; }
@keyframes fadeIn{ from{ opacity:0; transform:translateY(8px) } }

.select2-container--default .select2-selection--single{ min-height:38px; border:1px solid #ced4da; }
.select2-container--default .select2-selection--single .select2-selection__rendered{ line-height:36px; }
.sticky-panel{ position:sticky; top:20px; }

/* progress wizard */
.progress-wizard { position: relative; margin-bottom: 1.25rem; }
.progress-steps { position: relative; z-index: 2; display:flex; gap:0; padding:0; margin:0; list-style:none; }
.progress-steps .step-node {
    flex:1;
    text-align:center;
    cursor:pointer;
    padding:0 .25rem;
    position:relative;
}
.progress-steps .step-node:not(:last-child)::after {
    content:""; position:absolute; top:20px; right:0; width:100%; height:3px;
    background:#e9ecef; transform:translateX(50%); z-index:0;
}
.progress-bar-line {
    position:absolute; top:20px; left:0; height:3px; background:var(--primary);
    z-index:1; transition: width .25s ease; width:0%;
}
.progress-steps .circle {
    width:36px; height:36px; margin:0 auto 6px; border-radius:50%;
    border:2px solid #adb5bd; display:flex; align-items:center; justify-content:center;
    font-weight:600; background:#fff; transition:all .2s ease; position:relative; z-index:2;
}
.progress-steps .label { display:block; font-size:0.85rem; color:#6c757d; font-weight:500; }
.progress-steps .step-node.active .circle { border-color:var(--primary); background:var(--primary); color:#fff; }
.progress-steps .step-node.completed .circle { background:#198754; border-color:#198754; color:#fff; }
.progress-steps .step-node.active .label { color:var(--primary); }
.progress-steps .step-node.completed .label { color:#198754; }
.progress-steps .step-node:hover .circle { transform:scale(1.06); border-color:var(--primary); }

/* bookings UI */
.booking-row { border-radius:.375rem; border:1px solid #e9ecef; background:#fff; padding:.75rem; margin-bottom:.75rem; }
.small-muted { font-size:.85rem; color:#6c757d; }

/* summary image */
.payment-image { margin-top: -120px; max-height:120px; object-fit:contain; }
</style>

<body>
<div class="layout-wrapper">
    <?php $ttl->topbar("Edit Ticket - " . $data['id']); ?>
    <?php $ttl->navbar("Edit Ticket - " . $data['id']); ?>
    <div class="vertical-overlay"></div>

    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                <?php $ttl->breadcrumb("Edit Ticket", $data['id']); ?>
                <?php $ttl->get_alert(); ?>

                <div class="wizard-card p-0">
                    <div class="row g-0">
                        <!-- LEFT 70% -->
                        <div class="col-lg-8 p-4 border-end">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Edit Ticket #<?php echo htmlspecialchars($data['id']); ?></h5>
                                <?php if (!empty($data['added_on'])) { ?>
                                    <span class="badge bg-secondary">Created: <?php echo htmlspecialchars(substr($data['added_on'],0,16)); ?></span>
                                <?php } ?>
                            </div>

                            <div class="progress-wizard mb-4">
                                <ul id="progress-steps" class="progress-steps">
                                    <li data-step="1" class="step-node"><div class="circle">1</div><span class="label">Personal Info</span></li>
                                    <li data-step="2" class="step-node"><div class="circle">2</div><span class="label">Travel Details</span></li>
                                    <li data-step="3" class="step-node"><div class="circle">3</div><span class="label">Passengers</span></li>
                                    <li data-step="4" class="step-node"><div class="circle">4</div><span class="label">Bookings</span></li>
                                    <li data-step="5" class="step-node"><div class="circle">5</div><span class="label">Attachments</span></li>
                                </ul>
                                <div id="progress-bar" class="progress-bar-line"></div>
                            </div>

                            <form id="ticket-wizard" method="post" enctype="multipart/form-data" action="action.php" novalidate>
                                <input type="hidden" name="docket_id" value="<?php echo htmlspecialchars($data['id']); ?>">

                                <!-- STEP 1 -->
                                <div class="step active" data-step="1">
                                    <h5 class="mb-3">1. Personal Information</h5>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Title</label>
                                            <select class="form-select select2" name="id_title">
                                                <option value="">Select Title</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=38 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    $sel = ($data['id_title'] == $r['id']) ? 'selected' : '';
                                                    echo '<option value="'.$r['id'].'" '.$sel.'>'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">First Name</label>
                                            <input type="text" class="form-control" name="first_name" value="<?php echo ucwords(strtolower($data['first_name'])); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Last Name</label>
                                            <input type="text" class="form-control" name="last_name" value="<?php echo ucwords(strtolower($data['last_name'])); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Phone 1</label>
                                            <input type="text" class="form-control" name="phone1" value="<?php echo htmlspecialchars($data['phone1']); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Phone 2</label>
                                            <input type="text" class="form-control" name="phone2" value="<?php echo htmlspecialchars($data['phone2']); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Company</label>
                                            <input type="text" class="form-control" name="company_name" value="<?php echo htmlspecialchars($data['company_name']); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Email 1</label>
                                            <input type="email" class="form-control" name="email" value="<?php echo strtolower($data['email']); ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Email 2</label>
                                            <input type="email" class="form-control" name="email2" value="<?php echo strtolower($data['email2']); ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Nationality</label>
                                            <select class="form-select select2" name="nationality">
                                                <option value="">Select Nationality</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=44 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    $sel = ($data['nationality'] == $r['id']) ? 'selected' : '';
                                                    echo '<option value="'.$r['id'].'" '.$sel.'>'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- STEP 2 -->
                                <div class="step" data-step="2">
                                    <h5 class="mb-3">2. Travel Details</h5>
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label">Travel Type</label>
                                            <select class="form-select select2" name="travel_type">
                                                <option value="">Choose</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=16 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    $sel = ($data['travel_type'] == $r['id']) ? 'selected' : '';
                                                    echo '<option value="'.$r['id'].'" '.$sel.'>'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Origin</label>
                                            <input type="text" class="form-control autoairport" name="origin" value="<?php echo htmlspecialchars($data['origin']); ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Destination</label>
                                            <input type="text" class="form-control autoairport" name="destination" value="<?php echo htmlspecialchars($data['destination']); ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Customer Type</label>
                                            <select class="form-select select2" name="customer_type">
                                                <option value="">All</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=14 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    $sel = ($data['customer_type'] == $r['id']) ? 'selected' : '';
                                                    echo '<option value="'.$r['id'].'" '.$sel.'>'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Departure</label>
                                            <input type="text" class="form-control selector" name="departure_date" value="<?php echo substr($data['departure_date'],0,4)!='0000'?substr($data['departure_date'],0,10):''; ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Return</label>
                                            <input type="text" class="form-control selector" name="return_date" value="<?php echo substr($data['return_date'],0,4)!='0000'?substr($data['return_date'],0,10):''; ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Ticket Source</label>
                                            <select class="form-select select2" name="source" required>
                                                <option value="">Select</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=15 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    $sel = ($data['source'] == $r['id']) ? 'selected' : '';
                                                    echo '<option value="'.$r['id'].'" '.$sel.'>'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- STEP 3 -->
                                <div class="step" data-step="3">
                                    <h5 class="mb-3">3. Passengers</h5>
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle" id="passengerTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>First</th>
                                                    <th>Last</th>
                                                    <th>Type</th>
                                                    <th>Age</th>
                                                    <th>Nationality</th>
                                                    <th>Visa</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbody">
                                                <?php
                                                $flight_passenger = mysqli_query($conn, "SELECT * FROM tbl_passenger WHERE docket_id='".$data['id']."'");
                                                while($passenger_row = mysqli_fetch_assoc($flight_passenger)){ ?>
                                                    <tr>
                                                        <td>
                                                            <input type="hidden" name="passenger_ids[]" value="<?php echo $passenger_row['id']; ?>">
                                                            <input type="text" class="form-control w-100" name="first_name_<?php echo $passenger_row['id']; ?>" value="<?php echo htmlspecialchars($passenger_row['first_name']); ?>">
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control w-100" name="last_name_<?php echo $passenger_row['id']; ?>" value="<?php echo htmlspecialchars($passenger_row['last_name']); ?>">
                                                        </td>
                                                        <td>
                                                            <select name="type_<?php echo $passenger_row['id']; ?>" class="form-select">
                                                                <option value="">Select Passenger Type</option>
                                                                <?php
                                                                $qa = mysqli_query($conn,"SELECT id,name FROM tbl_tags WHERE del=0 AND idtp=57");
                                                                while($rr = mysqli_fetch_array($qa)){
                                                                    $sel = ($passenger_row['type'] == $rr['id']) ? 'selected' : '';
                                                                    echo "<option value='".$rr['id']."' $sel>".htmlspecialchars($rr['name'])."</option>";
                                                                }
                                                                ?>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control w-100" name="age_<?php echo $passenger_row['id']; ?>" value="<?php echo htmlspecialchars($passenger_row['age']); ?>">
                                                        </td>
                                                        <td>
                                                            <select name="nationality_<?php echo $passenger_row['id']; ?>" class="form-select">
                                                                <option value="">Select Nationality</option>
                                                                <?php
                                                                $qa = mysqli_query($conn,"SELECT id,name FROM tbl_tags WHERE del=0 AND idtp=44");
                                                                while($rr = mysqli_fetch_array($qa)){
                                                                    $sel = ($passenger_row['nationality'] == $rr['id']) ? 'selected' : '';
                                                                    echo "<option value='".$rr['id']."' $sel>".htmlspecialchars($rr['name'])."</option>";
                                                                }
                                                                ?>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <select name="visa_status_<?php echo $passenger_row['id']; ?>" class="form-select">
                                                                <option value="">Select Visa Status</option>
                                                                <?php
                                                                $qa = mysqli_query($conn,"SELECT id,name FROM tbl_tags WHERE del=0 AND idtp=45");
                                                                while($rr = mysqli_fetch_array($qa)){
                                                                    $sel = ($passenger_row['visa_status'] == $rr['id']) ? 'selected' : '';
                                                                    echo "<option value='".$rr['id']."' $sel>".htmlspecialchars($rr['name'])."</option>";
                                                                }
                                                                ?>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                <?php } ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-danger btn-sm" onclick="myDeleteFunction()">DELETE</button>
                                        <button type="button" class="btn btn-primary btn-sm" onclick="myCreateFunction()">ADD MORE</button>
                                    </div>
                                </div>

                                <!-- STEP 4 -->
                                <div class="step" data-step="4">
                                    <h5 class="mb-3">4. Bookings</h5>

                                    <ul class="nav nav-pills mb-3 flex-wrap gap-1" id="bookingTabs">
                                        <li class="nav-item">
                                            <button type="button" class="nav-link active" data-bs-toggle="pill" data-bs-target="#flights">Flights</button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" class="nav-link" data-bs-toggle="pill" data-bs-target="#hotels">Hotels</button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" class="nav-link" data-bs-toggle="pill" data-bs-target="#visas">Visas</button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" class="nav-link" data-bs-toggle="pill" data-bs-target="#transport">Transport</button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" class="nav-link" data-bs-toggle="pill" data-bs-target="#activities">Activities</button>
                                        </li>
                                        <li class="nav-item">
                                            <button type="button" class="nav-link" data-bs-toggle="pill" data-bs-target="#sightseeing">Sightseeing</button>
                                        </li>
                                    </ul>

                                    <div class="tab-content">

                                        <!-- FLIGHTS -->
                                        <div class="tab-pane fade show active" id="flights">
                                            <div id="flight_pnr">
                                                <?php
                                                // Existing FLIGHT PNRs from tbl_pnr (uf = 1)
                                                $update_pnr = '';
                                                $flight_pnr = mysqli_query($ttl->conn(),"SELECT * FROM tbl_pnr WHERE docket_id='".$data['id']."' AND uf='1'");
                                                while($pnr_row = mysqli_fetch_assoc($flight_pnr))
                                                {
                                                    $update_pnr.='<input type="hidden" class="form-control" name="flight_pnr_ids[]" value="'.$pnr_row['id'].'" >';
                                                    $update_pnr.='<fieldset class="content-group p-10" id="rand_'.$pnr_row['id'].'" ><legend class="text-bold">PNR - '.$pnr_row['pnr_ctry_dest'].'</legend><div class="row">';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text">PNR</span>';
                                                    $update_pnr.='<input type="text" class="form-control validate[minSize[6],maxSize[6]]" name="flight_pnr_'.$pnr_row['id'].'" value="'.$pnr_row['pnr_ctry_dest'].'"/>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Adult</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="flight_adult_'.$pnr_row['id'].'" value="'.$pnr_row['adult'].'"/>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Child</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="flight_child_'.$pnr_row['id'].'" value="'.$pnr_row['child'].'"/>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-2 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Infant</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="flight_infant_'.$pnr_row['id'].'" value="'.$pnr_row['infant'].'"/>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-1 mt-2 text-right">';
                                                    $update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2" type="button" title="Delete" onClick="DelPnr1('.$pnr_row['id'].');"> <i class="bx bxs-trash"></i> </button>';
                                                    $update_pnr.='</div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Airline</span>';
                                                    $update_pnr.='<input type="text" class="form-control airline validate[minSize[2],maxSize[2]]" name="flight_airline_'.$pnr_row['id'].'" value="'.$pnr_row['al_psp_htl'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
                                                    $update_pnr.='<select name="flight_supplier_'.$pnr_row['id'].'" class="form-control select-search validate[required]">';
                                                    $update_pnr.='<option value="">Choose Supplier</option>';
                                                    $a = mysqli_query($ttl->conn(),"SELECT id,name FROM tbl_supplier WHERE id_type='6' AND del='0'");
                                                    while($row = mysqli_fetch_array($a))
                                                    {
                                                        if($pnr_row['supplier']==$row['id'])
                                                            $update_pnr.='<option selected="selected" value="'.$row['id'].'">'.$row['name'].'</option>';
                                                        else
                                                            $update_pnr.='<option value="'.$row['id'].'">'.$row['name'].'</option>';
                                                    }
                                                    $update_pnr.='</select>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Departure Date</span>';
                                                    if(substr($pnr_row['departure_date'],0,4)!='0000')
                                                        $update_pnr.='<input type="text" class="form-control selector" name="flight_departure_date_'.$pnr_row['id'].'" value="'.substr($pnr_row['departure_date'],0,10).'" />';
                                                    else
                                                        $update_pnr.='<input type="text" class="form-control selector" name="flight_departure_date_'.$pnr_row['id'].'" value="" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Return Date</span>';
                                                    if(substr($pnr_row['return_date'],0,4)!='0000')
                                                        $update_pnr.='<input type="text" class="form-control selector" name="flight_return_date_'.$pnr_row['id'].'" value="'.substr($pnr_row['return_date'],0,10).'" />';
                                                    else
                                                        $update_pnr.='<input type="text" class="form-control selector" name="flight_return_date_'.$pnr_row['id'].'" value="" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="flight_comp_cost_'.$pnr_row['id'].'" value="'.$pnr_row['comp_cost'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="flight_cust_price_'.$pnr_row['id'].'" value="'.$pnr_row['cust_price'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="flight_margin_'.$pnr_row['id'].'" value="'.$pnr_row['margin'].'" disabled />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">TKT_Status</span>';
                                                    $update_pnr.='<select name="flight_tkt_st_'.$pnr_row['id'].'" class="form-control select-search validate[required]">';
                                                    $update_pnr.='<option value="0"'.($pnr_row['tkt_status']==0?' selected="selected"':'').'>Not Sent</option>';
                                                    $update_pnr.='<option value="1"'.($pnr_row['tkt_status']==1?' selected="selected"':'').'>Sent</option>';
                                                    $update_pnr.='</select>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='</div></fieldset>';
                                                }
                                                echo $update_pnr;
                                                ?>
                                            </div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_PNR()">+ Add Flight</button>
                                            </div>
                                        </div>

                                        <!-- HOTELS -->
                                        <div class="tab-pane fade" id="hotels">
                                            <div id="hotel_pnr">
                                                <?php
                                                $update_pnr = '';
                                                $hotel_pnr = mysqli_query($ttl->conn(),"SELECT * FROM tbl_pnr WHERE docket_id='".$data['id']."' AND uf='2'");
                                                while($pnr_row = mysqli_fetch_assoc($hotel_pnr))
                                                {
                                                    $update_pnr.='<input type="hidden" class="form-control" name="hotel_pnr_ids[]" value="'.$pnr_row['id'].'" >';
                                                    $update_pnr.='<fieldset class="content-group p-10" id="rand_'.$pnr_row['id'].'" ><legend class="text-bold">Hotel - '.$pnr_row['pnr_ctry_dest'].'</legend><div class="row">';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text">Destination</span>';
                                                    $update_pnr.='<input type="text" class="form-control" name="hotel_destination_'.$pnr_row['id'].'" value="'.$pnr_row['pnr_ctry_dest'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text">Hotel Name</span>';
                                                    $update_pnr.='<input type="text" class="form-control" name="hotel_name_'.$pnr_row['id'].'" value="'.$pnr_row['al_psp_htl'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Adult</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="hotel_adult_'.$pnr_row['id'].'" value="'.$pnr_row['adult'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-2 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Child</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="hotel_child_'.$pnr_row['id'].'" value="'.$pnr_row['child'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-1 mt-2 text-right">';
                                                    $update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2" type="button" title="Delete" onClick="DelPnr1('.$pnr_row['id'].');"> <i class="bx bxs-trash"></i> </button>';
                                                    $update_pnr.='</div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
                                                    $update_pnr.='<select name="hotel_supplier_'.$pnr_row['id'].'" class="form-control select-search">';
                                                    $update_pnr.='<option value="">Choose Supplier</option>';
                                                    $a = mysqli_query($ttl->conn(),"SELECT id,name FROM tbl_supplier WHERE id_type='8' AND del='0'");
                                                    while($row = mysqli_fetch_array($a))
                                                    {
                                                        if($pnr_row['supplier']==$row['id'])
                                                            $update_pnr.='<option selected="selected" value="'.$row['id'].'">'.$row['name'].'</option>';
                                                        else
                                                            $update_pnr.='<option value="'.$row['id'].'">'.$row['name'].'</option>';
                                                    }
                                                    $update_pnr.='</select>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="hotel_comp_cost_'.$pnr_row['id'].'" value="'.$pnr_row['comp_cost'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="hotel_cust_price_'.$pnr_row['id'].'" value="'.$pnr_row['cust_price'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="hotel_margin_'.$pnr_row['id'].'" value="'.$pnr_row['margin'].'" disabled />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Check-IN</span>';
                                                    if(substr($pnr_row['departure_date'],0,4)!='0000')
                                                        $update_pnr.='<input type="text" class="form-control selector" name="check_in_'.$pnr_row['id'].'" value="'.substr($pnr_row['departure_date'],0,10).'" />';
                                                    else
                                                        $update_pnr.='<input type="text" class="form-control selector" name="check_in_'.$pnr_row['id'].'" value="" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Check-Out</span>';
                                                    if(substr($pnr_row['return_date'],0,4)!='0000')
                                                        $update_pnr.='<input type="text" class="form-control selector" name="check_out_'.$pnr_row['id'].'" value="'.substr($pnr_row['return_date'],0,10).'" />';
                                                    else
                                                        $update_pnr.='<input type="text" class="form-control selector" name="check_out_'.$pnr_row['id'].'" value="" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='</div></fieldset>';
                                                }
                                                echo $update_pnr;
                                                ?>
                                            </div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Hotel()">+ Add Hotel</button>
                                            </div>
                                        </div>

                                        <!-- VISAS -->
                                        <div class="tab-pane fade" id="visas">
                                            <div id="visa_pnr">
                                                <?php
                                                $update_pnr='';
                                                $visa_pnr = mysqli_query($ttl->conn(),"SELECT * FROM tbl_pnr WHERE docket_id='".$data['id']."' AND uf='3'");
                                                while($pnr_row = mysqli_fetch_assoc($visa_pnr))
                                                {
                                                    $update_pnr.='<input type="hidden" class="form-control" name="visa_pnr_ids[]" value="'.$pnr_row['id'].'" >';
                                                    $update_pnr.='<fieldset class="content-group p-10" id="rand_'.$pnr_row['id'].'" ><legend class="text-bold">Visa - '.$pnr_row['pnr_ctry_dest'].'</legend><div class="row">';

                                                    $update_pnr.='<div class="col-lg-4 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text">Country Name</span>';
                                                    $update_pnr.='<input type="text" class="form-control" name="country_name_'.$pnr_row['id'].'" value="'.$pnr_row['pnr_ctry_dest'].'"/>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-4 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text">Passport Detail</span>';
                                                    $update_pnr.='<input type="text" class="form-control" name="passport_detail_'.$pnr_row['id'].'" value="'.$pnr_row['al_psp_htl'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-3 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text" id="basic-addon1">Supplier</span>';
                                                    $update_pnr.='<select name="visa_supplier_'.$pnr_row['id'].'" class="form-control select-search">';
                                                    $update_pnr.='<option value="">Choose Supplier</option>';
                                                    $a = mysqli_query($ttl->conn(),"SELECT id,name FROM tbl_supplier WHERE id_type='11' AND del='0'");
                                                    while($row = mysqli_fetch_array($a))
                                                    {
                                                        if($pnr_row['supplier']==$row['id'])
                                                            $update_pnr.='<option selected="selected" value="'.$row['id'].'">'.$row['name'].'</option>';
                                                        else
                                                            $update_pnr.='<option value="'.$row['id'].'">'.$row['name'].'</option>';
                                                    }
                                                    $update_pnr.='</select>';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-1 mt-2 text-right">';
                                                    $update_pnr.='<button class="btn btn-danger btn-sm mt 2 float-end me-2" type="button" title="Delete" onClick="DelPnr1('.$pnr_row['id'].');"> <i class="bx bxs-trash"></i> </button>';
                                                    $update_pnr.='</div>';

                                                    $update_pnr.='<div class="col-lg-4 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Company Cost</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="visa_comp_cost_'.$pnr_row['id'].'" value="'.$pnr_row['comp_cost'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-4 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Customer Price</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="visa_cust_price_'.$pnr_row['id'].'" value="'.$pnr_row['cust_price'].'" />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='<div class="col-lg-4 mt-2">';
                                                    $update_pnr.='<div class="input-group"> <span class="input-group-text ">Margin</span>';
                                                    $update_pnr.='<input type="text" class="form-control " name="visa_margin_'.$pnr_row['id'].'" value="'.$pnr_row['margin'].'" disabled />';
                                                    $update_pnr.='</div></div>';

                                                    $update_pnr.='</div></fieldset>';
                                                }
                                                echo $update_pnr;
                                                ?>
                                            </div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Visa()">+ Add Visa</button>
                                            </div>
                                        </div>

                                        <!-- TRANSPORT -->
                                        <div class="tab-pane fade" id="transport">
                                            <div id="transport_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Transport()">+ Add Transport</button>
                                            </div>
                                        </div>

                                        <!-- ACTIVITIES -->
                                        <div class="tab-pane fade" id="activities">
                                            <div id="activity_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Activity()">+ Add Activity</button>
                                            </div>
                                        </div>

                                        <!-- SIGHTSEEING -->
                                        <div class="tab-pane fade" id="sightseeing">
                                            <div id="sightseeing_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Sightseeing()">+ Add Sightseeing</button>
                                            </div>
                                        </div>

                                    </div><!-- /.tab-content -->
                                </div><!-- /.step 4 -->

                                <!-- STEP 5 -->
                                <div class="step" data-step="5">
                                    <h5 class="mb-3">5. Attachments & Comments</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Upload Documents</label>
                                        <input class="form-control" type="file" name="documents[]" multiple>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Remarks</label>
                                        <textarea class="form-control" rows="4" name="remarks_data"><?php // keep blank or fill last remark if desired ?></textarea>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" id="prevBtn" class="btn btn-secondary">Back</button>
                                    <button type="button" id="nextBtn" class="btn btn-primary">Next</button>
                                    <button type="submit" name="Update_Ticket" id="submitBtn" class="btn btn-success d-none">
                                        Update Ticket
                                    </button>
                                </div>
								<input type="hidden" id="hidden_tkt_status" name="tkt_status" value="">
								<input type="hidden" id="hidden_follow_date" name="follow_date" value="">
								<input type="hidden" id="hidden_sold_date" name="sold_date" value="">
								<input type="hidden" id="hidden_lost_reason" name="lost_reason" value="">

                            </form>

                            <!-- AI Assistant Panel (copied from create_ticket, adjusted for edit) -->
                            <div class="mt-4" id="ai_assistant_panel">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center py-2">
                                        <h6 class="mb-0 text-primary">
                                            <i class="bx bx-magic-wand me-1"></i> AI Travel Assistant
                                        </h6>
                                        <span class="badge bg-soft-primary text-primary small" id="ai_travel_type_badge">
                                            Travel Type: -
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-2 d-flex flex-wrap gap-2 align-items-center">
                                            <div class="flex-grow-1">
                                                <label class="form-label small mb-1">AI Itinerary / Suggestions</label>
                                                <div class="small text-muted">
                                                    For <strong>Packages</strong>, this will generate a day-wise itinerary
                                                    based on destination, dates, passengers & bookings.
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-primary" id="btn_generate_itinerary">
                                                <i class="bx bx-wand me-1"></i> Generate Itinerary
                                            </button>
                                        </div>

                                        <div class="border rounded bg-light p-2 small"
                                             style="min-height: 120px; max-height: 260px; overflow-y: auto;"
                                             id="ai_itinerary_box">
                                            <span class="text-muted">
                                                Adjust travel details (Step 2), passengers & bookings, then click
                                                <strong>Generate Itinerary</strong>.
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Package Itinerary Editor (for package-type trips) -->
                            <div class="mt-3 d-none" id="package_itinerary_editor">
								<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
									<h6 class="mb-0">Package Itinerary (Editable)</h6>
									<div class="btn-group">
										<button type="button" class="btn btn-sm btn-outline-secondary" id="btn_preview_itinerary" disabled>
											<i class="bx bx-show-alt"></i> Preview
										</button>
										<button type="button" class="btn btn-sm btn-outline-primary" id="btn_download_itinerary_pdf" disabled>
											<i class="bx bx-download"></i> Download PDF
										</button>
										<button type="button" class="btn btn-sm btn-outline-success" id="btn_email_itinerary" disabled>
											<i class="bx bx-mail-send"></i> Email Itinerary
										</button>
									</div>
								</div>
								<div id="itinerary_days_container">
									<!-- JS will inject Day cards -->
								</div>
							</div>
							
							<!-- Itinerary Additional Details -->
							<div class="mt-3 d-none" id="itinerary_meta_panel">
								<div class="card">
									<div class="card-header py-2">
										<h6 class="mb-0">Itinerary Details (Inclusions / Exclusions / Terms)</h6>
									</div>
									<div class="card-body">
										<div class="row g-3">
											<div class="col-12 col-md-6">
												<label class="form-label small mb-1">Inclusions</label>
												<textarea class="form-control form-control-sm"
														  rows="4"
														  id="itinerary_inclusions"></textarea>
											</div>
											<div class="col-12 col-md-6">
												<label class="form-label small mb-1">Exclusions</label>
												<textarea class="form-control form-control-sm"
														  rows="4"
														  id="itinerary_exclusions"></textarea>
											</div>
											<div class="col-12 col-md-6">
												<label class="form-label small mb-1">Terms &amp; Conditions</label>
												<textarea class="form-control form-control-sm"
														  rows="4"
														  id="itinerary_terms"></textarea>
											</div>
											<div class="col-12 col-md-6">
												<label class="form-label small mb-1">Cancellation Policy</label>
												<textarea class="form-control form-control-sm"
														  rows="4"
														  id="itinerary_cancellation"></textarea>
											</div>
											<div class="col-12 col-md-4">
												<label class="form-label small mb-1">Package Cost Display</label>
												<select class="form-select form-select-sm" id="itinerary_pricing_mode">
													<option value="single">Show only total package cost</option>
													<option value="breakdown">Show breakdown (flights / hotels / visas)</option>
												</select>
												<div class="form-text small">
													This controls the “Package Costing” section in Preview / PDF / Email.
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>

                        </div>

                        <!-- RIGHT 30% -->
                        <div class="col-lg-4 p-4 bg-light">
                            <div class="sticky-panel">
                                <h6 class="mb-3 text-primary">Lead Detail</h6>
                                <div class="card mb-4">
                                    <div class="card-body py-2">
                                        <ul class="list-unstyled mb-0 small" id="lead_info">
                                            <li class="py-1 border-bottom">
                                                <strong>Route:</strong>
                                                <span id="info_route">
                                                    <?php
                                                    $route = '';
                                                    if (!empty($data['origin']) || !empty($data['destination'])) {
                                                        $route = trim(($data['origin'] ?? '') . ( !empty($data['destination']) ? ' → ' . $data['destination'] : '' ));
                                                    }
                                                    echo $route !== '' ? htmlspecialchars($route) : '-';
                                                    ?>
                                                </span>
                                            </li>
                                            <li class="py-1 border-bottom">
                                                <strong>Travel:</strong>
                                                <span id="info_travel">
                                                    <?php
                                                    $travel = '';
                                                    if (substr($data['departure_date'],0,4)!='0000') {
                                                        $travel = substr($data['departure_date'],0,10);
                                                        if (substr($data['return_date'],0,4)!='0000') {
                                                            $travel .= ' → ' . substr($data['return_date'],0,10);
                                                        }
                                                    }
                                                    echo $travel !== '' ? htmlspecialchars($travel) : '-';
                                                    ?>
                                                </span>
                                            </li>
                                            <li class="py-1">
                                                <strong>Remarks:</strong>
                                                <span id="info_remarks">
                                                    <?php echo !empty($data['remarks']) ? htmlspecialchars($data['remarks']) : '-'; ?>
                                                </span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <h6 class="mb-3 text-primary">Customer Detail</h6>
                                <div class="card mb-3">
                                    <div class="card-body py-2">
                                        <ul class="list-unstyled mb-0 small" id="cust_info">
                                            <li class="py-1 border-bottom">
                                                <strong>Name:</strong>
                                                <span id="info_name">
                                                    <?php echo htmlspecialchars(trim($data['first_name'].' '.$data['last_name'])); ?>
                                                </span>
                                            </li>
                                            <li class="py-1 border-bottom">
                                                <strong>Phone:</strong>
                                                <span id="info_phone">
                                                    <?php echo htmlspecialchars($data['phone1']); ?>
                                                </span>
                                            </li>
                                            <li class="py-1">
                                                <strong>Email:</strong>
                                                <span id="info_email">
                                                    <?php echo htmlspecialchars($data['email']); ?>
                                                </span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <h6 class="mb-3 text-primary">Ticket Status</h6>
                                <div class="card mb-3">
                                    <div class="card-body py-2">
                                        <div class="mb-2">
                                            <label class="form-label small">Status</label>
                                            <select class="form-select select2" form="ticket-wizard" id="tkt_status" name="tkt_status" onchange="Check_Status()">
                                                <option value="">Select</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=32 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    $sel = ($data['tkt_status'] == $r['id']) ? 'selected' : '';
                                                    echo '<option value="'.$r['id'].'" '.$sel.'>'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>

                                        <div class="mb-2 <?php echo ($data['tkt_status'] == 35 ? '' : 'd-none'); ?>" id="lost_reason_div">
                                            <label class="form-label small">Lost Reason</label>
                                            <select class="form-select select2" form="ticket-wizard"  name="lost_reason" id="lost_reason">
                                                <option value="0">Select</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=54 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    $sel = ($data['lost_reason'] == $r['id']) ? 'selected' : '';
                                                    echo '<option value="'.$r['id'].'" '.$sel.'>'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>

                                        <div class="mb-2 <?php echo ($data['tkt_status'] == 36 ? '' : 'd-none'); ?>" id="follow_up_div">
                                            <label class="form-label small">Follow-up Date</label>
                                            <input type="text" class="form-control selector" form="ticket-wizard"  name="follow_date" id="follow_up"
                                                   value="<?php echo substr($data['follow_date'],0,4)!='0000'?substr($data['follow_date'],0,10):''; ?>">
                                        </div>

                                        <div class="mb-2 <?php echo ($data['tkt_status'] == 33 ? '' : 'd-none'); ?>" id="sale_date_div">
                                            <label class="form-label small">Sold Date</label>
                                            <input type="text" class="form-control selector" form="ticket-wizard" name="sold_date" id="sale_date"
       value="<?php echo substr($data['sold_date'],0,4)!='0000' ? substr($data['sold_date'],0,10) : ''; ?>">

                                        </div>
                                    </div>
                                </div>

								<!-- REMARKS HISTORY (right column) -->
<h6 class="mb-3 text-primary mt-3">Remarks History</h6>
<div class="card mb-3">
    <div class="card-body py-2">
        <?php
        $remarks = [];
        $q = mysqli_query($conn,
            "SELECT * 
               FROM tbl_remark
              WHERE docket_id = ".(int)$docket_id."
                AND uf = 1
              ORDER BY remark_date DESC");
        while ($r = mysqli_fetch_assoc($q)) $remarks[] = $r;

        if ($remarks): ?>
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr><th>#</th><th>Remark</th><th>By</th><th>Date</th></tr>
                </thead>
                <tbody>
                <?php
                $sr = 1;
                foreach ($remarks as $r):
                    $by = mysqli_fetch_assoc(mysqli_query($conn,
                        "SELECT CONCAT(firstname,' ',lastname) AS name
                           FROM tbl_user
                          WHERE id = ".(int)$r['remark_by']))['name'] ?? '';
                ?>
                    <tr>
                        <td><?php echo $sr; ?></td>
                        <td><?php echo nl2br(htmlspecialchars($r['remark'])); ?></td>
                        <td><?php echo htmlspecialchars($by); ?></td>
                        <td><?php echo htmlspecialchars(substr($r['remark_date'],0,16)); ?></td>
                    </tr>
                <?php
                    $sr++;
                endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-muted mb-0">No remarks yet.</p>
        <?php endif; ?>
    </div>
</div>
<!-- /REMARKS HISTORY -->
                                <!-- OFFICE / BRANCH INFO -->
                                <h6 class="mb-3 text-primary">Issuing Office</h6>
                                <div class="card mb-3">
                                    <div class="card-body py-2 small">
                                        <?php if ($office) { ?>
                                            <div class="mb-1">
                                                <strong><?php echo htmlspecialchars($office['company_legal_name'] ?: $office['office_name']); ?></strong>
                                            </div>
                                            <div class="mb-1">
                                                <?php echo htmlspecialchars($office['office_name']); ?>
                                                <?php if (!empty($office['country_name'])) { ?>
                                                    (<?php echo htmlspecialchars($office['country_name']); ?>)
                                                <?php } ?>
                                            </div>
                                            <div class="mb-1">
                                                <?php
                                                $addr_parts = array_filter([
                                                    $office['address_line1'] ?? '',
                                                    $office['address_line2'] ?? '',
                                                    ($office['city'] ?? ''),
                                                    ($office['state'] ?? ''),
                                                    ($office['pincode'] ?? ''),
                                                ]);
                                                echo !empty($addr_parts)
                                                    ? htmlspecialchars(implode(', ', $addr_parts))
                                                    : 'Address not set';
                                                ?>
                                            </div>
                                            <?php if (!empty($office['phone_main'])) { ?>
                                                <div class="mb-1">
                                                    <strong>Phone:</strong>
                                                    <?php echo htmlspecialchars($office['phone_main']); ?>
                                                </div>
                                            <?php } ?>
                                            <?php if (!empty($office['whatsapp_number'])) { ?>
                                                <div class="mb-1">
                                                    <strong>WhatsApp:</strong>
                                                    <?php echo htmlspecialchars($office['whatsapp_number']); ?>
                                                </div>
                                            <?php } ?>
                                            <?php if (!empty($office['email_main'])) { ?>
                                                <div class="mb-1">
                                                    <strong>Email:</strong>
                                                    <?php echo htmlspecialchars($office['email_main']); ?>
                                                </div>
                                            <?php } ?>
                                            <?php if (!empty($office['tax_label']) && !empty($office['tax_number'])) { ?>
                                                <div class="mb-1">
                                                    <strong><?php echo htmlspecialchars($office['tax_label']); ?>:</strong>
                                                    <?php echo htmlspecialchars($office['tax_number']); ?>
                                                </div>
                                            <?php } ?>
                                            <?php if (!empty($office['invoice_prefix'])) { ?>
                                                <div class="mb-1">
                                                    <strong>Invoice Prefix:</strong>
                                                    <?php echo htmlspecialchars($office['invoice_prefix']); ?>
                                                </div>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <div class="text-muted">
                                                Office/branch not set for this user.  
                                                Please assign a branch in Edit User.
                                            </div>
                                        <?php } ?>
                                    </div>
                                </div>

                                <!-- FINANCIAL SUMMARY -->
                                <h6 class="mb-3 text-primary mt-3">
                                    Financial Summary<?php echo $office_currency_code ? ' ('.$office_currency_code.')' : ''; ?>
                                </h6>
                                <div class="card">
                                    <div class="card-body small" id="finance_summary">
                                        <ul class="list-unstyled mb-2">
                                            <li class="d-flex justify-content-between">
                                                <span>Total Cost:</span>
                                                <strong id="sum_cost"><?php echo htmlspecialchars($office_currency_symbol); ?>0.00</strong>
                                            </li>
                                            <li class="d-flex justify-content-between">
                                                <span>Total Selling:</span>
                                                <strong id="sum_sell"><?php echo htmlspecialchars($office_currency_symbol); ?>0.00</strong>
                                            </li>
                                            <li class="d-flex justify-content-between">
                                                <span>Total Margin:</span>
                                                <strong id="sum_margin"><?php echo htmlspecialchars($office_currency_symbol); ?>0.00</strong>
                                            </li>
                                            <li class="d-flex justify-content-between">
                                                <span>Amount Paid:</span>
                                                <strong id="sum_paid">
                                                    <?php echo htmlspecialchars($office_currency_symbol . number_format($total_paid, 2)); ?>
                                                </strong>
                                            </li>
                                            <li class="d-flex justify-content-between">
                                            <span>Balance Remaining:</span>
                                            <strong id="sum_balance"><?php echo htmlspecialchars($office_currency_symbol); ?>0.00</strong>
                                            </li>
                                        </ul>

                                        <hr>
                                        <div class="text-center mt-3" style="margin-top: 0px !important; font-size: 0px !important;">
                                            <img id="payment_image" src="assets/images/pending.png" alt="Payment Status" class="payment-image">
                                        </div>
                                        <div class="small-muted mb-2">Payable to Suppliers</div>
                                        <ul class="list-unstyled mb-2" id="supplier_breakdown">
                                            <li class="text-muted">No supplier costs added yet.</li>
                                        </ul>
                                        <hr>
                                        <div class="mb-2">
                                            <label class="form-label small">Payment Status</label>
                                            <select id="payment_status"
                                                    name="payment_status"
                                                    class="form-select form-select-sm"
                                                    form="ticket-wizard">
                                                <option value="">Select</option>
                                                <option value="paid"   <?php echo ($current_payment_status === 'paid'   ? 'selected' : ''); ?>>Fully Paid</option>
                                                <option value="partial"<?php echo ($current_payment_status === 'partial'? 'selected' : ''); ?>>Partial Paid</option>
                                                <option value="pending"<?php echo ($current_payment_status === 'pending'? 'selected' : ''); ?>>Pending</option>
                                            </select>
                                        </div>
                                        <div class="mb-2 d-none" id="partial_payment_div">
                                            <label class="form-label small">Amount Paid</label>
                                            <input type="number"
                                                   class="form-control form-control-sm"
                                                   id="partial_amount"
                                                   name="partial_amount"
                                                   form="ticket-wizard"
                                                   placeholder="Enter amount paid">
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <small class="text-muted" id="payment_hint">
                                                Select status / amount, then click <strong>Save Payment</strong>.
                                            </small>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    id="btn_save_payment">
                                                <i class="bx bx-save"></i> Save Payment
                                            </button>
                                        </div>

                                        <input type="hidden" id="hidden_total_sell" value="">

                                        <div class="d-flex gap-2 justify-content-end mb-3 mt-3">
                                            <!-- Download Invoice PDF -->
                                            <a href="invoice_ticket.php?docket_id=<?php echo urlencode($_REQUEST['docket_id']); ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="bx bx-file"></i> Download Invoice (PDF)
                                            </a>

                                            <!-- Email Invoice to Customer -->
                                            <form action="action.php" method="post" class="d-inline">
                                                <input type="hidden" name="Send_Ticket_Invoice_Email" value="1">
                                                <input type="hidden" name="docket_id" value="<?php echo $data['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="bx bx-mail-send"></i> Email Invoice to Customer
                                                </button>
                                            </form>
                                        </div>

                                    </div>
                                </div>

                            </div><!-- sticky-panel end -->
                        </div><!-- right col end -->
                    </div><!-- row end -->
                </div><!-- wizard-card end -->
            </div><!-- container -->
        </div><!-- page-content -->
    </div><!-- main-content -->

    <?php $ttl->footer(); ?>
</div>
<?php
// Load existing itinerary row for this ticket (if any)
$itiRow = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT * FROM tbl_ticket_itinerary WHERE docket_id=".(int)$data['id']." LIMIT 1"
    )
);

$existing_itinerary_json = $itiRow['itinerary_json'] ?? '';
$existing_inclusions     = $itiRow['inclusions'] ?? '';
$existing_exclusions     = $itiRow['exclusions'] ?? '';
$existing_terms          = $itiRow['terms'] ?? '';
$existing_cancellation   = $itiRow['cancellation_policy'] ?? '';
$existing_pricing_mode   = $itiRow['pricing_mode'] ?? 'breakdown';
?>

<?php $ttl->footer_script(); ?>
<script>
// Office / currency globals for JS
var OFFICE_CURRENCY_SYMBOL = <?php echo json_encode($office_currency_symbol); ?>;
var OFFICE_CURRENCY_CODE   = <?php echo json_encode($office_currency_code); ?>;
var TOTAL_PAID_FROM_DB     = <?php echo json_encode((float)$total_paid); ?>;
var TOTAL_SELL_FOR_PAYMENT = 0; // updated from summary
// Existing itinerary meta from DB (if any)
var EXISTING_ITINERARY_JSON  = <?php echo json_encode($existing_itinerary_json ?: ''); ?>;
var EXISTING_ITI_INCLUSIONS  = <?php echo json_encode($existing_inclusions); ?>;
var EXISTING_ITI_EXCLUSIONS  = <?php echo json_encode($existing_exclusions); ?>;
var EXISTING_ITI_TERMS       = <?php echo json_encode($existing_terms); ?>;
var EXISTING_ITI_CANCELL     = <?php echo json_encode($existing_cancellation); ?>;
var EXISTING_PRICING_MODE    = <?php echo json_encode($existing_pricing_mode ?: 'breakdown'); ?>;

/* initialization */
flatpickr('.selector', { dateFormat: 'Y-m-d' });
$('.select2').select2({ width: '100%', dropdownParent: $('#ticket-wizard') });

/* Steps logic */
let current = 1; const total = 5;
function showStep(n){
    $('.step').removeClass('active');
    $(`.step[data-step="${n}"]`).addClass('active');
    $('#prevBtn').toggleClass('d-none', n===1);
    $('#nextBtn').toggleClass('d-none', n===total);
    $('#submitBtn').toggleClass('d-none', n!==total);
    const pct = ((n-1)/(total-1))*100;
    $('#progress-bar').css('width', pct + '%');
    $('#progress-steps li').each(function(i){
        $(this).toggleClass('active', i+1===n).toggleClass('completed', i+1<n);
    });
}
function validateVisibleStep(){
    const $step = $(`.step[data-step="${current}"]`);
    let valid = true;
    $step.find(':input[required]').each(function(){
        if(!this.checkValidity()){ valid=false; this.reportValidity(); return false; }
    });
    return valid;
}
$('#nextBtn').click(()=>{ if(!validateVisibleStep()) return; if(current<total){ current++; showStep(current); } });
$('#prevBtn').click(()=>{ if(current>1){ current--; showStep(current); } });
$(document).on('click','#progress-steps li',function(){
    const target=parseInt($(this).data('step'),10);
    if(target>=1 && target<=total){ current=target; showStep(current); }
});
showStep(current);

/* passenger add/delete (same pattern as create_ticket) */
function myCreateFunction() {
    var table = document.getElementById("tbody");
    var rowCount = table.rows.length;
    var row = table.insertRow(rowCount);
    var cell1 = row.insertCell(0);
    var cell2 = row.insertCell(1);
    var cell3 = row.insertCell(2);
    var cell4 = row.insertCell(3);
    var cell5 = row.insertCell(4);
    var cell6 = row.insertCell(5);

    cell1.innerHTML = "<input type='text' class='form-control w-100' name='p_first_name[]'>";
    cell2.innerHTML = "<input type='text' class='form-control w-100' name='p_last_name[]'>";

    cell3.innerHTML = `<?php
        $opts=''; $qa=mysqli_query($conn,"select id,name from tbl_tags where del=0 and idtp=57");
        while($rr=mysqli_fetch_array($qa)){ $opts .= "<option value='".$rr['id']."'>".addslashes($rr['name'])."</option>"; }
        echo "<select name='p_type[]' class=\"form-select js-pass-type\">".$opts."</select>";
    ?>`;
    cell4.innerHTML = "<input type='text' class='form-control w-100' name='p_age[]'>";

    cell5.innerHTML = `<?php
        $opts=''; $qa=mysqli_query($conn,"select id,name from tbl_tags where del=0 and idtp=44");
        while($rr=mysqli_fetch_array($qa)){ $opts .= "<option value='".$rr['id']."'>".addslashes($rr['name'])."</option>"; }
        echo "<select name='p_nationality[]' class=\"form-select js-pass-nat\">".$opts."</select>";
    ?>`;

    cell6.innerHTML = `<?php
        $opts=''; $qa=mysqli_query($conn,"select id,name from tbl_tags where del=0 and idtp=45");
        while($rr=mysqli_fetch_array($qa)){ $opts .= "<option value='".$rr['id']."'>".addslashes($rr['name'])."</option>"; }
        echo "<select name='p_visa_status[]' class=\"form-select js-pass-visa\">".$opts."</select>";
    ?>`;

    $(row).find('select').each(function(){
        $(this).select2({width:'100%', dropdownParent:$('#ticket-wizard')});
    });
}
function myDeleteFunction() {
    var table = document.getElementById("tbody");
    var rowCount = table.rows.length;
    if(rowCount>0) document.getElementById("tbody").deleteRow(rowCount-1);
}

/* Status toggles */
function Check_Status(){
    const v = $('#tkt_status').val();
    $('#lost_reason_div,#follow_up_div,#sale_date_div').addClass('d-none');
    if(v==35) $('#lost_reason_div').removeClass('d-none');
    if(v==36) $('#follow_up_div').removeClass('d-none');
    if(v==33) $('#sale_date_div').removeClass('d-none');
}

/* Remove appended block */
function DelPnr1(ID){ $("#rand_"+ID).remove(); }

/* AJAX Adders (reuse your existing action.php handlers) */
function Add_PNR(){
    $.post('action.php',{Add_PNR:1}, function(res){
        $('#flight_pnr').append(res);
        flatpickr('#flight_pnr .selector',{dateFormat:'Y-m-d'});
        $('#flight_pnr').find('.select2').each(function(){
            if(!$(this).data('select2')) $(this).select2({ width:'100%', dropdownParent:$('#ticket-wizard') });
        });
        updateSummaryCard();
    });
}
function Add_Hotel(){
    $.post('action.php',{Add_Hotel:1}, function(res){
        $('#hotel_pnr').append(res);
        flatpickr('#hotel_pnr .selector',{dateFormat:'Y-m-d'});
        $('#hotel_pnr').find('.select2').each(function(){
            if(!$(this).data('select2')) $(this).select2({ width:'100%', dropdownParent:$('#ticket-wizard') });
        });
        updateSummaryCard();
    });
}
function Add_Visa(){
    $.post('action.php',{Add_Visa:1}, function(res){
        $('#visa_pnr').append(res);
        $('#visa_pnr').find('.select2').each(function(){
            if(!$(this).data('select2')) $(this).select2({ width:'100%', dropdownParent:$('#ticket-wizard') });
        });
        updateSummaryCard();
    });
}
function Add_Transport(){
    $.post('action.php',{Add_Transport:1}, function(res){
        $('#transport_pnr').append(res);
        flatpickr('#transport_pnr .selector',{dateFormat:'Y-m-d'});
        $('#transport_pnr').find('.select2').each(function(){
            if(!$(this).data('select2')) $(this).select2({ width:'100%', dropdownParent:$('#ticket-wizard') });
        });
        updateSummaryCard();
    });
}
function Add_Activity(){
    $.post('action.php',{Add_Activity:1}, function(res){
        $('#activity_pnr').append(res);
        flatpickr('#activity_pnr .selector',{dateFormat:'Y-m-d'});
        $('#activity_pnr').find('.select2').each(function(){
            if(!$(this).data('select2')) $(this).select2({ width:'100%', dropdownParent:$('#ticket-wizard') });
        });
        updateSummaryCard();
    });
}
function Add_Sightseeing(){
    $.post('action.php',{Add_Sightseeing:1}, function(res){
        $('#sightseeing_pnr').append(res);
        flatpickr('#sightseeing_pnr .selector',{dateFormat:'Y-m-d'});
        $('#sightseeing_pnr').find('.select2').each(function(){
            if(!$(this).data('select2')) $(this).select2({ width:'100%', dropdownParent:$('#ticket-wizard') });
        });
        updateSummaryCard();
    });
}

/* Auto-margin calculation: now works for both [] and _ID patterns */
$(document).on('input', 'input[name*="_comp_cost"], input[name*="_cust_price"]', function(){
    const $block = $(this).closest('.booking-row, fieldset, .row');

    const comp = parseFloat($block.find('input[name*="_comp_cost"]').first().val()) || 0;
    const cust = parseFloat($block.find('input[name*="_cust_price"]').first().val()) || 0;
    const margin = cust - comp;

    let $margin = $block.find('input[name*="_margin"]').first();
    if ($margin.length) {
        $margin.val(margin.toFixed(2));
    } else {
        $block.find('input[disabled]').filter(function () {
            return /margin/i.test($(this).attr('name') || '');
        }).val(margin.toFixed(2));
    }

    updateSummaryCard();
});

/* Financial Summary */
function updateSummaryCard(){
    let totalCost = 0, totalSell = 0, totalMargin = 0;
    const supplierTotals = {}; // supplierId => cost amount

    // Flights
    $('#flight_pnr').find('input[name^="flight_comp_cost"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#flight_pnr').find('input[name^="flight_cust_price"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#flight_pnr').find('input[name^="flight_margin"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#flight_pnr').find('select[name^="flight_supplier"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name^="flight_comp_cost"]').first().val()
        ) || 0;
        if(!supplierTotals[id]) supplierTotals[id] = 0;
        supplierTotals[id] += comp;
    });

    // Hotels
    $('#hotel_pnr').find('input[name^="hotel_comp_cost"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#hotel_pnr').find('input[name^="hotel_cust_price"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#hotel_pnr').find('input[name^="hotel_margin"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#hotel_pnr').find('select[name^="hotel_supplier"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name^="hotel_comp_cost"]').first().val()
        ) || 0;
        if(!supplierTotals[id]) supplierTotals[id] = 0;
        supplierTotals[id] += comp;
    });

    // Visas
    $('#visa_pnr').find('input[name^="visa_comp_cost"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#visa_pnr').find('input[name^="visa_cust_price"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#visa_pnr').find('input[name^="visa_margin"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#visa_pnr').find('select[name^="visa_supplier"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name^="visa_comp_cost"]').first().val()
        ) || 0;
        if(!supplierTotals[id]) supplierTotals[id] = 0;
        supplierTotals[id] += comp;
    });

    // Transport
    $('#transport_pnr').find('input[name^="trans_comp_cost"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#transport_pnr').find('input[name^="trans_cust_price"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#transport_pnr').find('input[name^="trans_margin"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#transport_pnr').find('select[name^="trans_supplier"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name^="trans_comp_cost"]').first().val()
        ) || 0;
        if(!supplierTotals[id]) supplierTotals[id] = 0;
        supplierTotals[id] += comp;
    });

    // Activities
    $('#activity_pnr').find('input[name^="activity_comp_cost"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#activity_pnr').find('input[name^="activity_cust_price"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#activity_pnr').find('input[name^="activity_margin"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#activity_pnr').find('select[name^="activity_supplier"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name^="activity_comp_cost"]').first().val()
        ) || 0;
        if(!supplierTotals[id]) supplierTotals[id] = 0;
        supplierTotals[id] += comp;
    });

    // Sightseeing
    $('#sightseeing_pnr').find('input[name^="sight_comp_cost"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#sightseeing_pnr').find('input[name^="sight_cust_price"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#sightseeing_pnr').find('input[name^="sight_margin"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#sightseeing_pnr').find('select[name^="sight_supplier"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name^="sight_comp_cost"]').first().val()
        ) || 0;
        if(!supplierTotals[id]) supplierTotals[id] = 0;
        supplierTotals[id] += comp;
    });

    // Store total selling for AJAX / payments
    TOTAL_SELL_FOR_PAYMENT = totalSell;
    $('#hidden_total_sell').val(totalSell.toFixed(2));

    // Update totals in DOM
    $('#sum_cost').text(OFFICE_CURRENCY_SYMBOL + totalCost.toFixed(2));
    $('#sum_sell').text(OFFICE_CURRENCY_SYMBOL + totalSell.toFixed(2));
    $('#sum_margin').text(OFFICE_CURRENCY_SYMBOL + totalMargin.toFixed(2));

    // Supplier breakdown
    const $bd = $('#supplier_breakdown').empty();
    Object.entries(supplierTotals).forEach(([supId, amt]) => {
        if (!supId || supId === '0') return;

        let name = null;
        $('select[name*="_supplier"]').each(function(){
            const opt = $(this).find('option[value="'+supId+'"]').first();
            if(opt.length){ name = opt.text(); return false; }
        });
        if(!name) name = 'Supplier #' + supId;

        $bd.append(
            `<li class="d-flex justify-content-between">
                <span>${name}</span>
                <strong>${OFFICE_CURRENCY_SYMBOL}${amt.toFixed(2)}</strong>
             </li>`
        );

    });

    if ($.isEmptyObject(supplierTotals)) {
        $bd.append('<li class="text-muted">No supplier costs added yet.</li>');
    }

    // ---- Paid & Balance (historical + current input preview) ----
    var historicalPaid = window.TOTAL_PAID_FROM_DB || 0;
    var newPayment     = parseFloat($('#partial_amount').val()) || 0;

    var displayPaid = historicalPaid + newPayment;
    $('#sum_paid').text(OFFICE_CURRENCY_SYMBOL + displayPaid.toFixed(2));

    var balance = totalSell - displayPaid;
    if (balance < 0) balance = 0;
    $('#sum_balance').text(OFFICE_CURRENCY_SYMBOL + balance.toFixed(2));

    // If balance hits zero and there is some selling, auto reflect Fully Paid in UI
    if (totalSell > 0 && balance === 0) {
        $('#payment_status').val('paid');
        $('#payment_image').attr('src', 'assets/images/paid.png');
    }
}

/* Payment status logic (for image + partial field visibility) */
$('#payment_status').on('change', function(){
    const val = $(this).val();
    $('#partial_payment_div').addClass('d-none');
    let img = 'assets/images/pending.png';
    if(val === 'paid') img = 'assets/images/paid.png';
    else if(val === 'partial'){
        img = 'assets/images/partical.png';
        $('#partial_payment_div').removeClass('d-none');
    }
    $('#payment_image').attr('src', img);
});

/* Reflect partial amount typing into summary preview */
$('#partial_amount').on('input', function(){
    updateSummaryCard();
});

/* Save Payment button (AJAX to tbl_ticket_payment via action.php) */
$('#btn_save_payment').on('click', function () {
    var status = $('#payment_status').val();
    if (!status) {
        alert('Please select a payment status.');
        return;
    }

    var amount = 0;
    if (status === 'partial') {
        amount = parseFloat($('#partial_amount').val()) || 0;
        if (amount <= 0) {
            alert('Please enter partial amount greater than zero.');
            return;
        }
    } else {
        $('#partial_amount').val('');
    }

    var docketId   = <?php echo (int)$data['id']; ?>;
    var totalSell  = TOTAL_SELL_FOR_PAYMENT || 0;

    $.ajax({
        url: 'action.php',
        method: 'POST',
        dataType: 'json',
        data: {
            Save_Ticket_Payment: 1,
            docket_id: docketId,
            payment_status: status,
            partial_amount: amount,
            total_selling: totalSell
        },
        success: function (res) {
            if (!res || res.status !== 'ok') {
                alert(res && res.message ? res.message : 'Could not save payment.');
                return;
            }

            // Update global historical paid from DB
            window.TOTAL_PAID_FROM_DB = parseFloat(res.total_paid) || 0;

            // Clear input since this payment is now stored
            $('#partial_amount').val('');

            // Update summary values
            $('#sum_paid').text(OFFICE_CURRENCY_SYMBOL + parseFloat(res.total_paid).toFixed(2));
            $('#sum_balance').text(OFFICE_CURRENCY_SYMBOL + parseFloat(res.balance).toFixed(2));

            // Update dropdown & image
            $('#payment_status').val(res.payment_status).trigger('change');

            var img = 'assets/images/pending.png';
            if (res.payment_status === 'paid')   img = 'assets/images/paid.png';
            if (res.payment_status === 'partial') img = 'assets/images/partical.png';
            $('#payment_image').attr('src', img);

            // Recompute with new historical data
            updateSummaryCard();
        },
        error: function (xhr) {
            // This is where your "Error while saving payment." alert comes from
            console.log(xhr.responseText);
            alert('Error while saving payment.');
        }
    });
});


$(document).on('DOMNodeInserted DOMNodeRemoved',
    '#flight_pnr, #hotel_pnr, #visa_pnr, #transport_pnr, #activity_pnr, #sightseeing_pnr',
    function(){
        clearTimeout(window.__summaryDebounce);
        window.__summaryDebounce = setTimeout(updateSummaryCard, 150);
    }
);

/* Also run summary when any cost or supplier field changes */
$(document).on('input change',
    'input[name*="_comp_cost"], input[name*="_cust_price"], select[name*="_supplier"]',
    function(){
        updateSummaryCard();
    }
);

/* Prevent Enter on tabs from submitting */
$(document).on('keydown', '.nav-pills button', function(e){
    if(e.key === 'Enter') e.preventDefault();
});

/* Initial summary & status fix */
updateSummaryCard();
Check_Status();

/* -------- AI Itinerary helpers (adapted from create_ticket) -------- */
// Compute trip days based on ALL known dates: step-2 dates + hotel/flight/etc dates
function calculateTripDays(departure, ret, detailedBookings) {
    const dateObjs = [];

    // Step 2 dates
    if (departure) {
        const d = new Date(departure);
        if (!isNaN(d.getTime())) dateObjs.push(d);
    }
    if (ret) {
        const d = new Date(ret);
        if (!isNaN(d.getTime())) dateObjs.push(d);
    }

    // Hotel check-in / check-out
    (detailedBookings.hotels || []).forEach(h => {
        if (h.check_in) {
            const d = new Date(h.check_in);
            if (!isNaN(d.getTime())) dateObjs.push(d);
        }
        if (h.check_out) {
            const d = new Date(h.check_out);
            if (!isNaN(d.getTime())) dateObjs.push(d);
        }
    });

    // Flights departure / return
    (detailedBookings.flights || []).forEach(f => {
        if (f.departure_date) {
            const d = new Date(f.departure_date);
            if (!isNaN(d.getTime())) dateObjs.push(d);
        }
        if (f.return_date) {
            const d = new Date(f.return_date);
            if (!isNaN(d.getTime())) dateObjs.push(d);
        }
    });

    // You can add more date sources here in future (activities, sightseeing, etc.)

    if (dateObjs.length === 0) {
        // Absolute fallback: if there is truly no date anywhere, consider it a 1-day plan
        return 1;
    }

    // Find min / max date
    let minTime = dateObjs[0].getTime();
    let maxTime = dateObjs[0].getTime();
    dateObjs.forEach(d => {
        const t = d.getTime();
        if (t < minTime) minTime = t;
        if (t > maxTime) maxTime = t;
    });

    const diffMs   = maxTime - minTime;
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    let numDays    = diffDays + 1;   // inclusive range

    if (numDays < 1) numDays = 1;
    // NOTE: no "3-day" default and no artificial 20-day cap anymore
    return numDays;
}


function escapeHtml(text) {
    if (!text) return '';
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

/* Collect passengers (supports existing IDs and new [] rows) */
function collectPassengersForAI() {
    const passengers = [];
    $('#passengerTable tbody tr').each(function () {
        const $tr = $(this);

        // first name
        let first = $tr.find('input[name^="first_name_"]').val();
        if (first === undefined) first = $tr.find('input[name="p_first_name[]"]').val();
        first = first || '';

        // last name
        let last = $tr.find('input[name^="last_name_"]').val();
        if (last === undefined) last = $tr.find('input[name="p_last_name[]"]').val();
        last = last || '';

        // type
        let $typeSelect = $tr.find('select[name^="type_"]');
        if (!$typeSelect.length) $typeSelect = $tr.find('select[name="p_type[]"]');
        const type = $typeSelect.find('option:selected').text() || '';

        // age
        let age = $tr.find('input[name^="age_"]').val();
        if (age === undefined) age = $tr.find('input[name="p_age[]"]').val();
        age = age || '';

        // nationality
        let $natSelect = $tr.find('select[name^="nationality_"]');
        if (!$natSelect.length) $natSelect = $tr.find('select[name="p_nationality[]"]');
        const nat = $natSelect.find('option:selected').text() || '';

        // visa status
        let $visaSelect = $tr.find('select[name^="visa_status_"]');
        if (!$visaSelect.length) $visaSelect = $tr.find('select[name="p_visa_status[]"]');
        const visa  = $visaSelect.find('option:selected').text() || '';

        if (first || last) {
            passengers.push({
                name: (first + ' ' + last).trim(),
                type: type,
                age: age,
                nationality: nat,
                visa_status: visa
            });
        }
    });
    return passengers;
}

function collectDetailedBookingsForAI() {
    const flights = [];
    const hotels  = [];
    const visas   = [];
    const transports = [];
    const activities = [];
    const sightseeing = [];

    // ---- Flights (existing + newly added) ----
    $('#flight_pnr fieldset').each(function () {
        const $fs = $(this);
        flights.push({
            pnr:           $fs.find('input[name^="flight_pnr_"]').val() || '',
            airline:       $fs.find('input[name^="flight_airline_"]').val() || '',
            adult:         parseInt($fs.find('input[name^="flight_adult_"]').val() || 0, 10),
            child:         parseInt($fs.find('input[name^="flight_child_"]').val() || 0, 10),
            infant:        parseInt($fs.find('input[name^="flight_infant_"]').val() || 0, 10),
            supplier_id:   $fs.find('select[name^="flight_supplier_"]').val() || '',
            departure_date:$fs.find('input[name^="flight_departure_date_"]').val() || '',
            return_date:   $fs.find('input[name^="flight_return_date_"]').val() || '',
            comp_cost:     parseFloat($fs.find('input[name^="flight_comp_cost_"]').val() || 0),
            cust_price:    parseFloat($fs.find('input[name^="flight_cust_price_"]').val() || 0)
        });
    });

    // ---- Hotels ----
    $('#hotel_pnr fieldset').each(function () {
        const $fs = $(this);
        hotels.push({
            destination: $fs.find('input[name^="hotel_destination_"]').val() || '',
            hotel_name:  $fs.find('input[name^="hotel_name_"]').val() || '',
            adult:       parseInt($fs.find('input[name^="hotel_adult_"]').val() || 0, 10),
            child:       parseInt($fs.find('input[name^="hotel_child_"]').val() || 0, 10),
            supplier_id: $fs.find('select[name^="hotel_supplier_"]').val() || '',
            check_in:    $fs.find('input[name^="check_in_"]').val() || '',
            check_out:   $fs.find('input[name^="check_out_"]').val() || '',
            comp_cost:   parseFloat($fs.find('input[name^="hotel_comp_cost_"]').val() || 0),
            cust_price:  parseFloat($fs.find('input[name^="hotel_cust_price_"]').val() || 0)
        });
    });

    // ---- Visas ----
    $('#visa_pnr fieldset').each(function () {
        const $fs = $(this);
        visas.push({
            country_name:  $fs.find('input[name^="country_name_"]').val() || '',
            passport_info: $fs.find('input[name^="passport_detail_"]').val() || '',
            supplier_id:   $fs.find('select[name^="visa_supplier_"]').val() || '',
            comp_cost:     parseFloat($fs.find('input[name^="visa_comp_cost_"]').val() || 0),
            cust_price:    parseFloat($fs.find('input[name^="visa_cust_price_"]').val() || 0)
        });
    });

    // ---- Transport (structure depends on your Add_Transport HTML, adjust as needed) ----
    $('#transport_pnr .booking-row, #transport_pnr fieldset').each(function () {
        const $fs = $(this);
        transports.push({
            title:      $fs.find('input[name^="trans_title_"]').val() || '',
            date_from:  $fs.find('input[name^="trans_from_date_"]').val() || '',
            date_to:    $fs.find('input[name^="trans_to_date_"]').val() || '',
            supplier_id:$fs.find('select[name^="trans_supplier_"]').val() || '',
            comp_cost:  parseFloat($fs.find('input[name^="trans_comp_cost_"]').val() || 0),
            cust_price: parseFloat($fs.find('input[name^="trans_cust_price_"]').val() || 0)
        });
    });

    // ---- Activities ----
    $('#activity_pnr .booking-row, #activity_pnr fieldset').each(function () {
        const $fs = $(this);
        activities.push({
            title:      $fs.find('input[name^="activity_title_"]').val() || '',
            date:       $fs.find('input[name^="activity_date_"]').val() || '',
            supplier_id:$fs.find('select[name^="activity_supplier_"]').val() || '',
            comp_cost:  parseFloat($fs.find('input[name^="activity_comp_cost_"]').val() || 0),
            cust_price: parseFloat($fs.find('input[name^="activity_cust_price_"]').val() || 0)
        });
    });

    // ---- Sightseeing ----
    $('#sightseeing_pnr .booking-row, #sightseeing_pnr fieldset').each(function () {
        const $fs = $(this);
        sightseeing.push({
            title:      $fs.find('input[name^="sight_title_"]').val() || '',
            date:       $fs.find('input[name^="sight_date_"]').val() || '',
            supplier_id:$fs.find('select[name^="sight_supplier_"]').val() || '',
            comp_cost:  parseFloat($fs.find('input[name^="sight_comp_cost_"]').val() || 0),
            cust_price: parseFloat($fs.find('input[name^="sight_cust_price_"]').val() || 0)
        });
    });

    return {
        flights: flights,
        hotels: hotels,
        visas: visas,
        transports: transports,
        activities: activities,
        sightseeing: sightseeing
    };
}


$('#btn_generate_itinerary').on('click', function () {
    const travelTypeId   = $('select[name="travel_type"]').val() || '';
    const travelTypeText = $('select[name="travel_type"] option:selected').text() || '';
    const $step2      = $('.step[data-step="2"]');   // the travel-details pane
    const destination = $step2.find('input[name="destination"]:not(.template *)').val().trim();
    const origin      = $step2.find('input[name="origin"]:not(.template *)').val().trim();
    const departure   = $('input[name="departure_date"]').val() || '';
    const ret         = $('input[name="return_date"]').val() || '';

    if (!destination && !origin) {
        $('#ai_itinerary_box').html(
            '<span class="text-danger">Please fill at least Origin / Destination in Travel Details.</span>'
        );
        return;
    }

    const passengers       = collectPassengersForAI();
    const detailedBookings = collectDetailedBookingsForAI();
    const tripDays         = calculateTripDays(departure, ret, detailedBookings);

    $('#ai_itinerary_box').html(
        '<span class="text-muted">Generating itinerary (' + tripDays + ' day(s)), please wait...</span>'
    );

    const isPackage = (travelTypeText || '').toLowerCase().includes('package');

    $.ajax({
        url: 'action.php',
        method: 'POST',
        dataType: isPackage ? 'json' : 'json',  // if your backend now always returns JSON, use 'json' for both
        data: {
            Generate_Itinerary: 1,
            travel_type_id: travelTypeId,
            travel_type: travelTypeText,
            origin: origin,
            destination: destination,
            departure_date: departure,
            return_date: ret,
            num_days: tripDays,
            passengers_json: JSON.stringify(passengers),
            bookings_json: JSON.stringify(detailedBookings),
            remarks: $('textarea[name="remarks_data"]').val() || ''
        },
        success: function (res) {
            if (!res) {
                $('#ai_itinerary_box').html(
                    '<span class="text-warning">No response received from AI engine.</span>'
                );
                return;
            }

            if (isPackage) {
				renderPackageItineraryEditor(res);

				// show meta panel too
				$('#itinerary_meta_panel').removeClass('d-none');

				// if AI ever returns these fields in future, you can auto-fill:
				if (res.inclusions)  $('#itinerary_inclusions').val(res.inclusions);
				if (res.exclusions)  $('#itinerary_exclusions').val(res.exclusions);
				if (res.terms)       $('#itinerary_terms').val(res.terms);
				if (res.cancellation_policy) $('#itinerary_cancellation').val(res.cancellation_policy);
				if (res.pricing_mode) $('#itinerary_pricing_mode').val(res.pricing_mode);

				$('#ai_itinerary_box').html(
					'<span class="text-success">Itinerary generated below for ' + tripDays + ' day(s). You can edit it day-wise and add inclusions, exclusions & terms.</span>'
				);
			} else {
                // non-package: if your backend still returns HTML, switch dataType back to 'html'
                $('#package_itinerary_editor').addClass('d-none');
                $('#ai_itinerary_box').html(
                    res.html || res.itinerary_html || JSON.stringify(res)
                );
            }
        },
        error: function () {
            $('#ai_itinerary_box').html(
                '<span class="text-danger">Error calling AI service. Please try again.</span>'
            );
        }
    });
});


function renderPackageItineraryEditor(data) {
    if (!data || !Array.isArray(data.days) || data.days.length === 0) {
        $('#package_itinerary_editor').addClass('d-none');
        $('#itinerary_days_container').empty();
        $('#ai_itinerary_box').html('<span class="text-warning">AI did not return any days for the itinerary.</span>');
        return;
    }

    $('#package_itinerary_editor').removeClass('d-none');
    const $cont = $('#itinerary_days_container').empty();

    data.days.forEach(function (dayObj, idx) {
        const dayNumber = dayObj.day || (idx + 1);
        const date      = dayObj.date || '';
        const dayTitle  = dayObj.title || '';
        const summary   = dayObj.summary || '';
        const sectors   = Array.isArray(dayObj.sectors) ? dayObj.sectors : [];

        let sectorsHtml = '';
        sectors.forEach(function (sec, sIdx) {
            sectorsHtml += `
                <div class="border rounded p-2 mb-1 it-sector-row" data-sector-index="${sIdx}">
                    <div class="row g-1 align-items-center">
                        <div class="col-md-2">
                            <input type="text" class="form-control form-control-sm it-sector-time"
                                   placeholder="Time" value="${escapeHtml(sec.time_label || '')}">
                        </div>
                        <div class="col-md-3">
                            <input type="text" class="form-control form-control-sm it-sector-headline"
                                   placeholder="Headline" value="${escapeHtml(sec.headline || '')}">
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control form-control-sm it-sector-details"
                                   placeholder="Details" value="${escapeHtml(sec.details || '')}">
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <input type="text" class="form-control form-control-sm it-sector-image"
                                   placeholder="Image URL" value="${escapeHtml(sec.image_url || '')}">
                            <button type="button" class="btn btn-sm btn-outline-danger it-btn-del-sector" title="Delete">
                                &times;
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });

        const cardHtml = `
            <div class="card mb-2" data-day="${dayNumber}" data-date="${escapeHtml(date)}" data-day-index="${idx}">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Day ${dayNumber}</strong>
                        ${date ? `<span class="text-muted small ms-2">${escapeHtml(date)}</span>` : ''}
                    </div>
                    <span class="text-muted small">Editable</span>
                </div>
                <div class="card-body p-2">
                    <div class="mb-2">
                        <label class="form-label small mb-1">Day Title</label>
                        <input type="text" class="form-control form-control-sm it-day-title"
                               value="${escapeHtml(dayTitle)}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Plan / Highlights</label>
                        <textarea class="form-control form-control-sm it-day-summary" rows="3">${escapeHtml(summary)}</textarea>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small mb-1">Day Sectors / Activities</label>
                        <div class="it-sectors" data-day-index="${idx}">
                            ${sectorsHtml || '<div class="text-muted small">No sectors yet. Add below.</div>'}
                        </div>
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary mt-1 it-btn-add-sector"
                                data-day-index="${idx}">
                            + Add Sector / Activity
                        </button>
                    </div>
                </div>
            </div>
        `;
        $cont.append(cardHtml);
    });

    $('#btn_preview_itinerary, #btn_download_itinerary_pdf, #btn_email_itinerary')
    .prop('disabled', false);
}

$(document).on('click', '.it-btn-add-sector', function () {
    const dayIndex = $(this).data('day-index');
    const $dayCard = $(`.card[data-day-index="${dayIndex}"]`);
    const $wrap    = $dayCard.find('.it-sectors');

    const newHtml = `
        <div class="border rounded p-2 mb-1 it-sector-row">
            <div class="row g-1 align-items-center">
                <div class="col-md-2">
                    <input type="text" class="form-control form-control-sm it-sector-time"
                           placeholder="Time">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control form-control-sm it-sector-headline"
                           placeholder="Headline">
                </div>
                <div class="col-md-5">
                    <input type="text" class="form-control form-control-sm it-sector-details"
                           placeholder="Details">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <input type="text" class="form-control form-control-sm it-sector-image"
                           placeholder="Image URL">
                    <button type="button" class="btn btn-sm btn-outline-danger it-btn-del-sector" title="Delete">
                        &times;
                    </button>
                </div>
            </div>
        </div>
    `;

    if ($wrap.find('.text-muted.small').length) {
        $wrap.empty();
    }
    $wrap.append(newHtml);
});

$(document).on('click', '.it-btn-del-sector', function () {
    const $row = $(this).closest('.it-sector-row');
    const $wrap = $row.closest('.it-sectors');
    $row.remove();

    if ($wrap.find('.it-sector-row').length === 0) {
        $wrap.html('<div class="text-muted small">No sectors yet. Add below.</div>');
    }
});

function collectItineraryFromEditor() {
    const days = [];
    $('#itinerary_days_container .card').each(function (idx) {
        const $card     = $(this);
        const dayNumber = parseInt($card.data('day'), 10) || (idx + 1);
        const date      = $card.data('date') || '';
        const title     = $card.find('.it-day-title').val() || '';
        const summary   = $card.find('.it-day-summary').val() || '';

        const sectors = [];
        $card.find('.it-sector-row').each(function () {
            const $row = $(this);
            const timeLabel = $row.find('.it-sector-time').val() || '';
            const headline  = $row.find('.it-sector-headline').val() || '';
            const details   = $row.find('.it-sector-details').val() || '';
            const imageUrl  = $row.find('.it-sector-image').val() || '';

            if (timeLabel || headline || details || imageUrl) {
                sectors.push({
                    time_label: timeLabel,
                    headline:   headline,
                    details:    details,
                    image_url:  imageUrl
                });
            }
        });

        days.push({
            day:     dayNumber,
            date:    date,
            title:   title,
            summary: summary,
            sectors: sectors
        });
    });

    const destination = $('input[name="destination"]').val() || '';
    const title = destination
        ? `Itinerary for ${destination}`
        : 'Custom Package Itinerary';

    // extra meta fields
    const inclusions   = $('#itinerary_inclusions').val() || '';
    const exclusions   = $('#itinerary_exclusions').val() || '';
    const terms        = $('#itinerary_terms').val() || '';
    const cancellation = $('#itinerary_cancellation').val() || '';
    const pricingMode  = $('#itinerary_pricing_mode').val() || 'breakdown';

    return {
        title: title,
        days:  days,
        inclusions:           inclusions,
        exclusions:           exclusions,
        terms:                terms,
        cancellation_policy:  cancellation,
        pricing_mode:         pricingMode
    };
}


function saveItineraryDraft(thenDo) {
    const itinerary = collectItineraryFromEditor();
    if (!itinerary.days || itinerary.days.length === 0) {
        $('#ai_itinerary_box').html('<span class="text-danger">No days found to save.</span>');
        if (typeof thenDo === 'function') thenDo(false);
        return;
    }

    $('#ai_itinerary_box').html('<span class="text-muted">Saving itinerary...</span>');

    $.ajax({
        url: 'action.php',
        method: 'POST',
        dataType: 'json',
                data: {
					Save_Itinerary: 1,
					itinerary_type: 'package',
					itinerary_json: JSON.stringify(itinerary),
					docket_id: <?php echo (int)$data['id']; ?>,
					inclusions: $('#itinerary_inclusions').val() || '',
					exclusions: $('#itinerary_exclusions').val() || '',
					terms: $('#itinerary_terms').val() || '',
					cancellation_policy: $('#itinerary_cancellation').val() || '',
					pricing_mode: $('#itinerary_pricing_mode').val() || 'breakdown'
				},
        success: function (res) {
            if (res && res.status === 'ok') {
                $('#ai_itinerary_box').html(
                    '<span class="text-success">Itinerary saved. Processing your request...</span>'
                );
                if (typeof thenDo === 'function') thenDo(true);
            } else {
                $('#ai_itinerary_box').html(
                    '<span class="text-danger">Failed to save itinerary.</span>'
                );
                if (typeof thenDo === 'function') thenDo(false);
            }
        },
        error: function () {
            $('#ai_itinerary_box').html(
                '<span class="text-danger">Error while saving itinerary.</span>'
            );
            if (typeof thenDo === 'function') thenDo(false);
        }
    });
}

		   // Preview in new tab/window
$('#btn_preview_itinerary').on('click', function () {
    saveItineraryDraft(function (ok) {
        if (!ok) return;
        window.open('itinerary_preview.php?docket_id=<?php echo (int)$data["id"]; ?>', '_blank');
    });
});

// Download PDF
$('#btn_download_itinerary_pdf').on('click', function () {
    saveItineraryDraft(function (ok) {
        if (!ok) return;
        window.open('itinerary_pdf.php?docket_id=<?php echo (int)$data["id"]; ?>', '_blank');
    });
});

// Email to customer
$('#btn_email_itinerary').on('click', function () {
    saveItineraryDraft(function (ok) {
        if (!ok) return;

        $('#ai_itinerary_box').html('<span class="text-muted">Sending itinerary via email...</span>');

        $.ajax({
            url: 'action.php',
            method: 'POST',
            dataType: 'json',
            data: {
                Email_Itinerary: 1,
                docket_id: <?php echo (int)$data['id']; ?>
            },
            success: function (res) {
                if (res && res.status === 'ok') {
                    $('#ai_itinerary_box').html(
                        '<span class="text-success">Itinerary emailed to customer.</span>'
                    );
                } else {
                    $('#ai_itinerary_box').html(
                        '<span class="text-danger">Failed to send itinerary email.</span>'
                    );
                }
            },
            error: function () {
                $('#ai_itinerary_box').html(
                    '<span class="text-danger">Error while sending itinerary email.</span>'
                );
            }
        });
    });
});

// -------- Load existing itinerary when opening the ticket --------
var EXISTING_ITINERARY_TYPE = <?php echo json_encode($existing_itinerary_type); ?>;
var EXISTING_ITINERARY_JSON = <?php echo json_encode($existing_itinerary_json); ?>;
var EXISTING_ITINERARY_HTML = <?php echo json_encode($existing_itinerary_html); ?>;

(function initExistingItinerary() {
    // If we have a saved package-style JSON itinerary
    if (EXISTING_ITINERARY_TYPE === 'package' && EXISTING_ITINERARY_JSON) {
        try {
            var parsed = JSON.parse(EXISTING_ITINERARY_JSON);

            // Render in the day-wise editor (this also enables Preview/PDF/Email buttons)
            renderPackageItineraryEditor(parsed);

            $('#ai_itinerary_box').html(
                '<span class="text-muted">Loaded saved itinerary from database. You can edit it and use Preview / PDF / Email.</span>'
            );
        } catch (e) {
            console.error('Failed to parse saved itinerary JSON', e);
        }
    }

    // If someday you also save non-package/simple HTML itineraries:
    if (EXISTING_ITINERARY_TYPE === 'simple' && EXISTING_ITINERARY_HTML) {
        $('#package_itinerary_editor').addClass('d-none');
        $('#ai_itinerary_box').html(EXISTING_ITINERARY_HTML);
    }
})();

/* Travel type badge updates */
$('select[name="travel_type"]').on('change', function () {
    const txt = $(this).find('option:selected').text() || '-';
    $('#ai_travel_type_badge').text('Travel Type: ' + txt);
});
(function initTravelTypeBadge(){
    const txt = $('select[name="travel_type"]').find('option:selected').text() || '-';
    $('#ai_travel_type_badge').text('Travel Type: ' + (txt || '-'));
})();

/* sync ticket status hidden fields */
$('#tkt_status').on('change', function() {
    $('#hidden_tkt_status').val($(this).val());
});

$('#follow_up').on('change', function() {
    $('#hidden_follow_date').val($(this).val());
});

$('#sale_date').on('change', function() {
    $('#hidden_sold_date').val($(this).val());
});

$('#lost_reason').on('change', function() {	
    $('#hidden_lost_reason').val($(this).val());
});
// ----- Initialize itinerary editor from existing DB data (if any) -----
(function initExistingItineraryFromDB() {
    if (!EXISTING_ITINERARY_JSON) {
        return;
    }

    try {
        var data = JSON.parse(EXISTING_ITINERARY_JSON);
        if (data && Array.isArray(data.days) && data.days.length > 0) {
            renderPackageItineraryEditor(data);
            $('#package_itinerary_editor').removeClass('d-none');
            $('#itinerary_meta_panel').removeClass('d-none');
        }
    } catch (e) {
        console.warn('Could not parse existing itinerary JSON', e);
    }

    if (EXISTING_ITI_INCLUSIONS) {
        $('#itinerary_inclusions').val(EXISTING_ITI_INCLUSIONS);
    }
    if (EXISTING_ITI_EXCLUSIONS) {
        $('#itinerary_exclusions').val(EXISTING_ITI_EXCLUSIONS);
    }
    if (EXISTING_ITI_TERMS) {
        $('#itinerary_terms').val(EXISTING_ITI_TERMS);
    }
    if (EXISTING_ITI_CANCELL) {
        $('#itinerary_cancellation').val(EXISTING_ITI_CANCELL);
    }
    $('#itinerary_pricing_mode').val(EXISTING_PRICING_MODE || 'breakdown');
})();

</script>
</body>
</html>
