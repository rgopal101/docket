<?php
/* create_ticket.php — Final integrated wizard
   - Clickable progress steps
   - 6 booking tabs (flights/hotels/visas/transport/activities/sightseeing)
   - Add buttons call action.php to append blocks
   - Auto margin calculation & live financial summary + supplier breakdown
   - Payment status dropdown + partial amount + dynamic PNG
   - Prefill from lead_id via action.php?get_lead_details=
*/
include('inc/lib.php');
$ttl = new TTL_Library();
$conn = $ttl->conn();
if ($ttl->check_user() == false) {
    header("location:index.php");
    exit;
}

if (!isset($_SESSION)) session_start();

/**
 * Office / Currency detection (same pattern as edit_ticket.php)
 */
$current_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

// Default office / currency
$office                  = null;
$office_currency_symbol  = '₹';
$office_currency_code    = 'INR';
$office_id               = 0;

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

$ttl->head_inner("Create Ticket");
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

/* progress wizard (aligned with edit_ticket.php) */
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
    content:"";
    position:absolute;
    top:20px;
    right:0;
    width:100%;
    height:3px;
    background:#e9ecef;
    transform:translateX(50%);
    z-index:0;
}
.progress-bar-line {
    position:absolute;
    top:20px;
    left:0;
    height:3px;
    background:var(--primary);
    z-index:1;
    transition: width .25s ease;
    width:0%;
}
.progress-steps .circle {
    width:36px;
    height:36px;
    margin:0 auto 6px;
    border-radius:50%;
    border:2px solid #adb5bd;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:600;
    background:#fff;
    transition:all .2s ease;
    position:relative;
    z-index:2;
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

/* summary images */
.payment-image { margin-top: -120px; max-height:120px; object-fit:contain; }

</style>

<body>
<div class="layout-wrapper">
    <?php $ttl->topbar("Create Ticket"); ?>
    <?php $ttl->navbar("Create Ticket"); ?>
    <div class="vertical-overlay"></div>

    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                <?php $ttl->breadcrumb("Create Ticket", ''); ?>
                <?php $ttl->get_alert(); ?>

                <div class="wizard-card p-0">
                    <div class="row g-0">
                        <!-- LEFT 70% -->
                        <div class="col-lg-8 p-4 border-end">

                            <!-- Header similar to edit_ticket -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Create Ticket</h5>
                                <!-- No created badge yet on new ticket -->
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
                                <!-- STEP 1 -->
                                <div class="step active" data-step="1">
                                    <h5 class="mb-3">1. Personal Information</h5>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Title</label>
                                            <select class="form-select select2" name="id_title" required>
                                                <option value="">Select Title</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=38 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['name']).'</option>';
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">First Name</label>
                                            <input type="text" class="form-control" name="first_name" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Last Name</label>
                                            <input type="text" class="form-control" name="last_name" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Phone 1</label>
                                            <input type="text" class="form-control" name="phone1" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Phone 2</label>
                                            <input type="text" class="form-control" name="phone2">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Company</label>
                                            <input type="text" class="form-control" name="company_name">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Email 1</label>
                                            <input type="email" class="form-control" name="email" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Email 2</label>
                                            <input type="email" class="form-control" name="email2">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Nationality</label>
                                            <select class="form-select select2" name="nationality">
                                                <option value="">Select Nationality</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=44 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['name']).'</option>';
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
                                                while ($r = mysqli_fetch_array($a)) echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['name']).'</option>';
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Origin</label>
                                            <input type="text" class="form-control autoairport" name="origin">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Destination</label>
                                            <input type="text" class="form-control autoairport" name="destination">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Customer Type</label>
                                            <select class="form-select select2" name="customer_type">
                                                <option value="">All</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=14 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['name']).'</option>';
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Departure</label>
                                            <input type="text" class="form-control selector" name="departure_date">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Return</label>
                                            <input type="text" class="form-control selector" name="return_date">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Ticket Source</label>
                                            <select class="form-select select2" name="source" required>
                                                <option value="">Select</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=15 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['name']).'</option>';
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
                                            <tbody id="tbody"></tbody>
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
                                        <div class="tab-pane fade show active" id="flights">
                                            <div id="flight_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_PNR()">+ Add Flight</button>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="hotels">
                                            <div id="hotel_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Hotel()">+ Add Hotel</button>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="visas">
                                            <div id="visa_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Visa()">+ Add Visa</button>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="transport">
                                            <div id="transport_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Transport()">+ Add Transport</button>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="activities">
                                            <div id="activity_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Activity()">+ Add Activity</button>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="sightseeing">
                                            <div id="sightseeing_pnr"></div>
                                            <div class="text-end">
                                                <button type="button" class="btn btn-primary btn-sm mt-2" onclick="Add_Sightseeing()">+ Add Sightseeing</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- STEP 5 -->
                                <div class="step" data-step="5">
                                    <h5 class="mb-3">5. Attachments & Comments</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Upload Documents</label>
                                        <input class="form-control" type="file" name="documents[]" multiple>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Remarks</label>
                                        <textarea class="form-control" rows="4" name="remarks_data"></textarea>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between mt-4">
                                    <button type="button" id="prevBtn" class="btn btn-secondary">Back</button>
                                    <button type="button" id="nextBtn" class="btn btn-primary">Next</button>
                                    <button type="submit" name="Create_Ticket" id="submitBtn" class="btn btn-success d-none">
                                        Create Ticket
                                    </button>
                                </div>

                                <!-- hidden office id so action.php can store it -->
                                <input type="hidden" name="office_id" value="<?php echo (int)$office_id; ?>">

                            </form>

                            <!-- AI Assistant Panel -->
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
                                                Fill Travel Details (Step 2), add passengers & bookings, then click
                                                <strong>Generate Itinerary</strong>.
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Package Itinerary Editor (only used for package-type trips) -->
                            <div class="mt-3 d-none" id="package_itinerary_editor">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0">Package Itinerary (Editable)</h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn_save_itinerary" disabled>
                                        <i class="bx bx-save"></i> Save Itinerary (coming next step)
                                    </button>
                                </div>
                                <div id="itinerary_days_container">
                                    <!-- JS will inject Day 1 / Day 2 cards here -->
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
                                                <strong>Route:</strong> <span id="info_route">-</span>
                                            </li>
                                            <li class="py-1 border-bottom">
                                                <strong>Travel:</strong> <span id="info_travel">-</span>
                                            </li>
                                            <li class="py-1">
                                                <strong>Remarks:</strong> <span id="info_remarks">-</span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <h6 class="mb-3 text-primary">Customer Detail</h6>
                                <div class="card mb-3">
                                    <div class="card-body py-2">
                                        <ul class="list-unstyled mb-0 small" id="cust_info">
                                            <li class="py-1 border-bottom">
                                                <strong>Name:</strong> <span id="info_name">-</span>
                                            </li>
                                            <li class="py-1 border-bottom">
                                                <strong>Phone:</strong> <span id="info_phone">-</span>
                                            </li>
                                            <li class="py-1">
                                                <strong>Email:</strong> <span id="info_email">-</span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <h6 class="mb-3 text-primary">Ticket Status</h6>
                                <div class="card mb-3">
                                    <div class="card-body py-2">
                                        <div class="mb-2">
											<label class="form-label small">Status</label>
											<select class="form-select select2" form="ticket-wizard" id="tkt_status" name="tkt_status" onchange="Check_Status()" required data-required-msg="Please select a ticket status">
												<option value="">Select</option>
												<?php
												$a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=32 AND del=0 ORDER BY ord");
												while ($r = mysqli_fetch_array($a)) {
													echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['name']).'</option>';
												}
												?>
											</select>
										</div>

                                        <div class="mb-2 d-none" id="lost_reason_div">
                                            <label class="form-label small">Lost Reason</label>
                                            <select class="form-select select2" form="ticket-wizard" name="lost_reason" id="lost_reason">
                                                <option value="0">Select</option>
                                                <?php
                                                $a = mysqli_query($conn, "SELECT id,name FROM tbl_tags WHERE idtp=54 AND del=0 ORDER BY ord");
                                                while ($r = mysqli_fetch_array($a)) {
                                                    echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['name']).'</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>

                                        <div class="mb-2 d-none" id="follow_up_div">
                                            <label class="form-label small">Follow-up Date</label>
                                            <input type="text" class="form-control selector" form="ticket-wizard" name="follow_date" id="follow_up">
                                        </div>

                                        <div class="mb-2 d-none" id="sale_date_div">
                                            <label class="form-label small">Sold Date</label>
                                            <input type="text" class="form-control selector" form="ticket-wizard" name="sold_date" id="sale_date">
                                        </div>
                                    </div>
                                </div>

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
                                        </ul>
                                        <hr>
                                        <div class="text-center mt-3" style="margin-top: 0px !important; font-size: 0px !important;">
                                            <img id="payment_image" src="assets/images/pending.png" alt="Payment Status" class="payment-image">
                                        </div>
                                        <div class="small-muted mb-2">Payable to Suppliers</div>
                                        <ul class="list-unstyled mb-2" id="supplier_breakdown">
                                            <!-- Filled by JS -->
                                        </ul>
                                        <hr>
                                        <div class="mb-2" style="display: none;">
                                            <label class="form-label small">Payment Status</label>
                                            <select id="payment_status" name="payment_status" class="form-select form-select-sm">
                                                <option value="">Select</option>
                                                <option value="paid">Fully Paid</option>
                                                <option value="partial">Partial Paid</option>
                                                <option value="pending">Pending</option>
                                            </select>
                                        </div>
                                        <div class="mb-2 d-none" id="partial_payment_div">
                                            <label class="form-label small">Amount Paid</label>
                                            <input type="number" class="form-control form-control-sm" id="partial_amount" name="partial_amount" placeholder="Enter amount paid">
                                        </div>
                                        <div class="small text-muted mt-2">
                                            Invoice PDF & email options will be available on the Edit Ticket screen after this ticket is created.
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

<?php $ttl->footer_script(); ?>

<script>
// Office / currency globals for JS
var OFFICE_CURRENCY_SYMBOL = <?php echo json_encode($office_currency_symbol); ?>;
var OFFICE_CURRENCY_CODE   = <?php echo json_encode($office_currency_code); ?>;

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

	/* Ensure ticket status is present before submitting the whole form */
$('#ticket-wizard').on('submit', function(e){
    const $status = $('#tkt_status');
    if (!$status.val()) {
        e.preventDefault();
        const msg = $status.data('required-msg') || 'Please select ticket status';
        // show a small inline message
        if ($('#tkt_status').next('.invalid-feedback').length === 0) {
            $('<div class="invalid-feedback d-block">'+msg+'</div>').insertAfter($('#tkt_status').closest('.select2-container').length ? $('#tkt_status').closest('.select2-container') : $status);
        } else {
            $('#tkt_status').next('.invalid-feedback').text(msg).show();
        }
        // open select2 for quick correction (if select2)
        if ($status.data('select2')) {
            $status.select2('open');
        } else {
            $status.focus();
        }
        return false;
    } else {
        // remove any leftover inline message
        $('#tkt_status').next('.invalid-feedback').remove();
    }
});

	
/* passenger add/delete */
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
    // passenger types
    cell3.innerHTML = `<?php
        $opts=''; $qa=mysqli_query($ttl->conn(),"select id,name from tbl_tags where del=0 and idtp=57");
        while($rr=mysqli_fetch_array($qa)) { $opts .= "<option value='".$rr['id']."'>".addslashes($rr['name'])."</option>"; }
        echo "<select name='p_type[]' class='form-select js-pass-type'>".$opts."</select>";
    ?>`;
    cell4.innerHTML = "<input type='text' class='form-control w-100' name='p_age[]'>";
    // nationality
    cell5.innerHTML = `<?php
        $opts=''; $qa=mysqli_query($ttl->conn(),"select id,name from tbl_tags where del=0 and idtp=44");
        while($rr=mysqli_fetch_array($qa)) { $opts .= "<option value='".$rr['id']."'>".addslashes($rr['name'])."</option>"; }
        echo "<select name='p_nationality[]' class='form-select js-pass-nat'>".$opts."</select>";
    ?>`;
    // visa status
    cell6.innerHTML = `<?php
        $opts=''; $qa=mysqli_query($ttl->conn(),"select id,name from tbl_tags where del=0 and idtp=45");
        while($rr=mysqli_fetch_array($qa)) { $opts .= "<option value='".$rr['id']."'>".addslashes($rr['name'])."</option>"; }
        echo "<select name='p_visa_status[]' class='form-select js-pass-visa'>".$opts."</select>";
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

/* AJAX Adders */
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

/* Auto-margin calculation */
$(document).on('input', 'input[name$="_comp_cost[]"], input[name$="_cust_price[]"]', function(){
    const $block = $(this).closest('.booking-row, fieldset');
    const comp = parseFloat($block.find('input[name$="_comp_cost[]"]').first().val()) || 0;
    const cust = parseFloat($block.find('input[name$="_cust_price[]"]').first().val()) || 0;
    const margin = cust - comp;
    let $margin = $block.find('input[name$="_margin[]"]').first();
    if($margin.length) {
        $margin.val(margin.toFixed(2));
    } else {
        $block.find('input[disabled]').filter(function(){
            return /margin/i.test($(this).attr('name') || '');
        }).val(margin.toFixed(2));
    }
    updateSummaryCard();
});

/* Financial summary */
function updateSummaryCard(){
    let totalCost = 0, totalSell = 0, totalMargin = 0;
    const supplierTotals = {};

    // Flights
    $('#flight_pnr').find('input[name$="flight_comp_cost[]"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#flight_pnr').find('input[name$="flight_cust_price[]"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#flight_pnr').find('input[name$="flight_margin[]"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#flight_pnr').find('select[name$="flight_supplier[]"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name$="flight_comp_cost[]"]').val()
        ) || 0;
        supplierTotals[id] = (supplierTotals[id]||0) + comp;
    });

    // Hotels
    $('#hotel_pnr').find('input[name$="hotel_comp_cost[]"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#hotel_pnr').find('input[name$="hotel_cust_price[]"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#hotel_pnr').find('input[name$="hotel_margin[]"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#hotel_pnr').find('select[name$="hotel_supplier[]"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name$="hotel_comp_cost[]"]').val()
        ) || 0;
        supplierTotals[id] = (supplierTotals[id]||0) + comp;
    });

    // Visas
    $('#visa_pnr').find('input[name$="visa_comp_cost[]"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#visa_pnr').find('input[name$="visa_cust_price[]"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#visa_pnr').find('input[name$="visa_margin[]"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#visa_pnr').find('select[name$="visa_supplier[]"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name$="visa_comp_cost[]"]').val()
        ) || 0;
        supplierTotals[id] = (supplierTotals[id]||0) + comp;
    });

    // Transport
    $('#transport_pnr').find('input[name$="trans_comp_cost[]"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#transport_pnr').find('input[name$="trans_cust_price[]"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#transport_pnr').find('input[name$="trans_margin[]"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#transport_pnr').find('select[name$="trans_supplier[]"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name$="trans_comp_cost[]"]').val()
        ) || 0;
        supplierTotals[id] = (supplierTotals[id]||0) + comp;
    });

    // Activities
    $('#activity_pnr').find('input[name$="activity_comp_cost[]"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#activity_pnr').find('input[name$="activity_cust_price[]"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#activity_pnr').find('input[name$="activity_margin[]"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#activity_pnr').find('select[name$="activity_supplier[]"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name$="activity_comp_cost[]"]').val()
        ) || 0;
        supplierTotals[id] = (supplierTotals[id]||0) + comp;
    });

    // Sightseeing
    $('#sightseeing_pnr').find('input[name$="sight_comp_cost[]"]').each(function(){
        totalCost += parseFloat($(this).val()) || 0;
    });
    $('#sightseeing_pnr').find('input[name$="sight_cust_price[]"]').each(function(){
        totalSell += parseFloat($(this).val()) || 0;
    });
    $('#sightseeing_pnr').find('input[name$="sight_margin[]"]').each(function(){
        totalMargin += parseFloat($(this).val()) || 0;
    });
    $('#sightseeing_pnr').find('select[name$="sight_supplier[]"]').each(function(){
        const id = $(this).val() || '';
        const comp = parseFloat(
            $(this).closest('.booking-row, fieldset, .row')
                   .find('input[name$="sight_comp_cost[]"]').val()
        ) || 0;
        supplierTotals[id] = (supplierTotals[id]||0) + comp;
    });

    // Update totals (with office currency)
    $('#sum_cost').text(OFFICE_CURRENCY_SYMBOL + totalCost.toFixed(2));
    $('#sum_sell').text(OFFICE_CURRENCY_SYMBOL + totalSell.toFixed(2));
    $('#sum_margin').text(OFFICE_CURRENCY_SYMBOL + totalMargin.toFixed(2));

    // Supplier breakdown
    const $bd = $('#supplier_breakdown').empty();
    Object.entries(supplierTotals).forEach(([supId, amt])=>{
        if(!supId || supId === '0') return;

        let name = null;
        $('select[name$="_supplier[]"]').each(function(){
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

    if($.isEmptyObject(supplierTotals)) {
        $bd.append('<li class="text-muted">No supplier costs added yet.</li>');
    }
}

/* Payment status */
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

$('#partial_amount').on('input', function(){
    // reserved for future logic if needed
});

/* Recompute summary when DOM changes */
$(document).on('DOMNodeInserted DOMNodeRemoved',
    '#flight_pnr, #hotel_pnr, #visa_pnr, #transport_pnr, #activity_pnr, #sightseeing_pnr',
    function(){
        clearTimeout(window.__summaryDebounce);
        window.__summaryDebounce = setTimeout(updateSummaryCard, 150);
    }
);

/* Also run summary when cost/supplier changes */
$(document).on('input change',
    'input[name$="_comp_cost[]"], input[name$="_cust_price[]"], select[name$="flight_supplier[]"], select[name$="hotel_supplier[]"], select[name$="visa_supplier[]"], select[name$="trans_supplier[]"], select[name$="activity_supplier[]"], select[name$="sight_supplier[]"]',
    function(){
        updateSummaryCard();
    }
);

/* Prefill from URL params or lead_id */
const params = new URLSearchParams(window.location.search);
function val(name){ return params.get(name) || ''; }
if(val('name')) $('input[name="first_name"]').val(val('name'));
if(val('phone')) $('input[name="phone1"]').val(val('phone'));
if(val('email')) $('input[name="email"]').val(val('email'));
if(val('destination')) $('input[name="destination"]').val(val('destination'));
if(val('travel_type')) $('select[name="travel_type"]').val(val('travel_type')).trigger('change');
if(val('remarks')) $('textarea[name="remarks_data"]').val(val('remarks'));
$('#info_name').text(val('name') || '-');
$('#info_phone').text(val('phone') || '-');
$('#info_email').text(val('email') || '-');
$('#info_route').text(val('origin') && val('destination') ? val('origin') + ' → ' + val('destination') : (val('destination') || '-'));
$('#info_travel').text(val('departure') && val('return') ? val('departure') + ' → ' + val('return') : '-');
$('#info_remarks').text(val('remarks') || '-');

const leadId = params.get('lead_id');
if(leadId){
    $.getJSON('action.php', { get_lead_details: leadId }, function(data){
        if(data){
            $('input[name="first_name"]').val(data.first_name || '');
            $('input[name="last_name"]').val(data.last_name || '');
            $('input[name="phone1"]').val(data.phone || '');
            $('input[name="email"]').val(data.email || '');
            $('input[name="destination"]').val(data.destination || '');
            $('select[name="travel_type"]').val(data.travel_type || '').trigger('change');
            $('textarea[name="remarks_data"]').val(data.remarks || '');
            $('#info_name').text((data.first_name||'') + ' ' + (data.last_name||''));
            $('#info_phone').text(data.phone || '-');
            $('#info_email').text(data.email || '-');
            $('#info_route').text((data.origin||'') + (data.destination ? ' → ' + data.destination : ''));
            $('#info_travel').text((data.departure_date||'') + (data.return_date ? ' → '+data.return_date : ''));
            $('#info_remarks').text(data.remarks || '-');
        }
    });
}

/* Prevent Enter on tabs from submitting */
$(document).on('keydown', '.nav-pills button', function(e){
    if(e.key === 'Enter') e.preventDefault();
});

/* Initial summary */
updateSummaryCard();

/* AI travel type badge */
$('select[name="travel_type"]').on('change', function () {
    const txt = $(this).find('option:selected').text() || '-';
    $('#ai_travel_type_badge').text('Travel Type: ' + txt);
});
(function initTravelTypeBadge(){
    const txt = $('select[name="travel_type"]').find('option:selected').text() || '-';
    if (txt !== '') {
        $('#ai_travel_type_badge').text('Travel Type: ' + txt);
    }
})();

/* --- AI itinerary functions --- */
function collectPassengersForAI() {
    const passengers = [];
    $('#passengerTable tbody tr').each(function () {
        const $tr = $(this);
        const first = $tr.find('input[name="p_first_name[]"]').val() || '';
        const last  = $tr.find('input[name="p_last_name[]"]').val() || '';
        const type  = $tr.find('select[name="p_type[]"] option:selected').text() || '';
        const age   = $tr.find('input[name="p_age[]"]').val() || '';
        const nat   = $tr.find('select[name="p_nationality[]"] option:selected').text() || '';
        const visa  = $tr.find('select[name="p_visa_status[]"] option:selected').text() || '';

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

function collectBookingSummaryForAI() {
    return {
        flights: $('#flight_pnr .booking-row').length,
        hotels: $('#hotel_pnr .booking-row').length,
        visas: $('#visa_pnr .booking-row').length,
        transports: $('#transport_pnr .booking-row').length,
        activities: $('#activity_pnr .booking-row').length,
        sightseeing: $('#sightseeing_pnr .booking-row').length
    };
}

$('#btn_generate_itinerary').on('click', function () {
    const travelTypeId   = $('select[name="travel_type"]').val() || '';
    const travelTypeText = $('select[name="travel_type"] option:selected').text() || '';
    const $step2      = $('.step[data-step="2"]');   // the travel-details pane
	const destination = $step2.find('input[name="destination"]:not(.template *)').val().trim();
	const origin      = $step2.find('input[name="origin"]:not(.template *)').val().trim();
	const departure      = $('input[name="departure_date"]').val() || '';
    const ret            = $('input[name="return_date"]').val() || '';

    if (!destination && !origin) {
        $('#ai_itinerary_box').html(
            '<span class="text-danger">Please fill at least Origin / Destination in Travel Details.</span>'
        );
        return;
    }

    const passengers = collectPassengersForAI();
    const bookings   = collectBookingSummaryForAI();
    const tripDays   = calculateTripDays(departure, ret);

    $('#ai_itinerary_box').html(
        '<span class="text-muted">Generating itinerary (' + tripDays + ' day(s)), please wait...</span>'
    );

    const isPackage = (travelTypeText || '').toLowerCase().includes('package');

    $.ajax({
        url: 'action.php',
        method: 'POST',
        dataType: isPackage ? 'json' : 'html',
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
            bookings_json: JSON.stringify(bookings),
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
                $('#ai_itinerary_box').html(
                    '<span class="text-success">Itinerary generated below for ' + tripDays + ' day(s). You can edit it day-wise.</span>'
                );
            } else {
                $('#package_itinerary_editor').addClass('d-none');
                $('#ai_itinerary_box').html(res);
            }
        },
        error: function () {
            $('#ai_itinerary_box').html(
                '<span class="text-danger">Error calling AI service. Please try again.</span>'
            );
        }
    });
});

function calculateTripDays(departure, ret) {
    if (!departure && !ret) return 3;
    if (departure && !ret) return 1;

    try {
        const d1 = new Date(departure);
        const d2 = new Date(ret);

        if (isNaN(d1.getTime()) || isNaN(d2.getTime())) {
            return 3;
        }

        const diffMs   = d2.getTime() - d1.getTime();
        const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
        let numDays    = diffDays + 1;

        if (numDays < 1)  numDays = 1;
        if (numDays > 20) numDays = 20;
        return numDays;
    } catch (e) {
        return 3;
    }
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

    $('#btn_save_itinerary').prop('disabled', false);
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

    return {
        title: title,
        days:  days
    };
}

$('#btn_save_itinerary').on('click', function () {
    const itinerary = collectItineraryFromEditor();
    if (!itinerary.days || itinerary.days.length === 0) {
        $('#ai_itinerary_box').html('<span class="text-danger">No days found to save.</span>');
        return;
    }

    $('#ai_itinerary_box').html('<span class="text-muted">Saving itinerary draft...</span>');

    $.ajax({
        url: 'action.php',
        method: 'POST',
        dataType: 'json',
        data: {
            Save_Itinerary: 1,
            itinerary_json: JSON.stringify(itinerary)
        },
        success: function (res) {
            if (res && res.status === 'ok') {
                $('#ai_itinerary_box').html(
                    '<span class="text-success">Itinerary draft saved (server side). It can be linked to the ticket later.</span>'
                );
            } else {
                $('#ai_itinerary_box').html(
                    '<span class="text-danger">Failed to save itinerary draft.</span>'
                );
            }
        },
        error: function () {
            $('#ai_itinerary_box').html(
                '<span class="text-danger">Error while saving itinerary draft.</span>'
            );
        }
    });
});
</script>
</body>
</html>
