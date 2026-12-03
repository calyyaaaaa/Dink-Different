<?php //opening tag
session_start();

// Keep logged-in admins strictly inside admin.php
if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'){
    header("Location: admin.php");
    exit();
}

//database credentials
$serverName="LAPTOP-8S7TNGE2\SQLEXPRESS";
$connectionOptions=[
    "Database"=>"DLSU",
    "Uid"=>"",
    "PWD"=>""
    ];
// connect to database
$connect=sqlsrv_connect($serverName,$connectionOptions);
if($connect==false){
    die(print_r(sqlsrv_errors(),true));
}

$msg = "";
if(isset($_GET['date']) && $_GET['date'] != ""){
    $selectedDate = $_GET['date'];
} else {
    $selectedDate = date('Y-m-d');
}

if(isset($_GET['search'])){
    $search = $_GET['search'];
} else {
    $search = "";
}

// 1. HANDLE COURT BOOKING SUBMISSION
if(isset($_POST['book_court'])){
    if(!isset($_SESSION['user_id'])){
        echo "<script>alert('Please login first to book a court!'); window.location.href='login.html';</script>";
        exit();
    }

    if($_SESSION['role'] == 'admin'){
        echo "<script>alert('Admin accounts cannot book courts.'); window.location.href='admin.php';</script>";
        exit();
    }

    $userId = $_SESSION['user_id'];
    $courtId = $_POST['court_id'];
    $bDate = $_POST['booking_date'];
    $startTime = $_POST['start_time'];
    $hours = (int)$_POST['duration'];

    // Calculate end time (e.g., 06:00 + 2 hours = 08:00)
    $startHour = (int)substr($startTime, 0, 2);
    $endHour = $startHour + $hours;
    $endTime = str_pad($endHour, 2, "0", STR_PAD_LEFT) . ":00";

    // Get court and venue details
    $cRes = sqlsrv_query($connect, "SELECT c.*, v.venue_name FROM courts c INNER JOIN venues v ON c.venue_id = v.venue_id WHERE c.court_id = '$courtId'");
    $court = sqlsrv_fetch_array($cRes, SQLSRV_FETCH_ASSOC);

    // Check overlap in court_bookings and blocked_slots
    $ovBook = sqlsrv_query($connect, "SELECT booking_id FROM court_bookings WHERE court_id = '$courtId' AND CAST(booking_date AS DATE) = '$bDate' AND CAST(status AS VARCHAR(20)) = 'confirmed' AND LEFT(CAST(start_time AS VARCHAR(20)), 5) < '$endTime' AND LEFT(CAST(end_time AS VARCHAR(20)), 5) > '$startTime'");
    $ovBlock = sqlsrv_query($connect, "SELECT blocked_id FROM blocked_slots WHERE court_id = '$courtId' AND CAST(block_date AS DATE) = '$bDate' AND LEFT(CAST(start_time AS VARCHAR(20)), 5) < '$endTime' AND LEFT(CAST(end_time AS VARCHAR(20)), 5) > '$startTime'");

    if(sqlsrv_fetch_array($ovBook) || sqlsrv_fetch_array($ovBlock)){
        $msg = "<div class='alert alert-danger'>Selected time slot overlaps with an existing booking or blocked maintenance hour!</div>";
    }
    else{
        $totalAmount = $hours * $court['hourly_rate'];

        // Insert into court_bookings
        $sqlBook = "INSERT INTO court_bookings(court_id, user_id, booking_date, start_time, end_time, total_amount, status, created_at)
                    VALUES('$courtId', '$userId', '$bDate', '$startTime', '$endTime', '$totalAmount', 'confirmed', GETDATE())";
        $resBook = sqlsrv_query($connect, $sqlBook);
        if($resBook == false){
            die(print_r(sqlsrv_errors(),true));
        }

        // Get generated booking_id
        $maxBook = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT MAX(booking_id) AS bid FROM court_bookings"));
        $bookingId = $maxBook['bid'];

        // Insert receipt into activity_receipts
        $receiptCode = "DD-CR-" . date('Ymd') . "-" . rand(1000, 9999);
        $actTitle = $court['court_name'] . " (" . $startTime . " - " . $endTime . ")";
        $vName = $court['venue_name'];

        $sqlRec = "INSERT INTO activity_receipts(receipt_code, user_id, activity_type, reference_id, activity_title, venue_name, activity_date, amount_paid, payment_status, issued_at)
                   VALUES('$receiptCode', '$userId', 'court_rental', '$bookingId', '$actTitle', '$vName', '$bDate', '$totalAmount', 'paid', GETDATE())";
        sqlsrv_query($connect, $sqlRec);

        $msg = "<div class='alert alert-success'>Court Reserved! Receipt Code: <strong>$receiptCode</strong> (Total: P" . number_format($totalAmount, 2) . ")</div>";
    }
}

// 2. FETCH ACTIVE COURTS WITH CAST SEARCH
$sql = "SELECT c.*, v.venue_name, v.location_text, v.city, v.description, v.photo_url, v.opening_time, v.closing_time
        FROM courts c
        INNER JOIN venues v ON c.venue_id = v.venue_id
        WHERE c.is_active = 1";

if($search != ""){
    $sql .= " AND (CAST(v.venue_name AS VARCHAR(150)) LIKE '%$search%'
              OR CAST(v.city AS VARCHAR(100)) LIKE '%$search%'
              OR CAST(v.location_text AS VARCHAR(255)) LIKE '%$search%'
              OR CAST(c.court_name AS VARCHAR(120)) LIKE '%$search%')";
}
$sql .= " ORDER BY v.venue_name ASC, c.court_name ASC";
$courtsRes = sqlsrv_query($connect, $sql);
if($courtsRes == false){
    die(print_r(sqlsrv_errors(),true));
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Court Rental - Dink Different</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=3">
  </head>
  <body>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">Dink Different</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="open-plays.php">Open Plays</a></li>
                    <li class="nav-item"><a class="nav-link active" href="court-rental.php">Court Rental</a></li>
                    <li class="nav-item"><a class="nav-link" href="rankings.php">Rankings</a></li>
                    <?php if(isset($_SESSION['user_id'])){ ?>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                    <?php } else { ?>
                        <li class="nav-item"><a class="nav-link" href="login.html">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.html">Register</a></li>
                    <?php } ?>
                </ul>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <h2 class="fw-bold mb-3">Pickleball Court Rental</h2>
            <?php echo $msg; ?>

            <!-- DATE PICKER & VENUE SEARCH -->
            <form method="GET" class="card p-3 mb-4 shadow-sm">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">CHOOSE DATE</label>
                        <input type="date" name="date" class="form-control" value="<?php echo $selectedDate; ?>">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-bold small">SEARCH VENUE, CITY, OR COURT</label>
                        <input type="text" name="search" class="form-control" placeholder="e.g. Silang, Amadeo, Tagaytay..." value="<?php echo $search; ?>">
                    </div>
                    <div class="col-md-3 d-flex gap-1">
                        <button type="submit" class="btn btn-success w-100">Search</button>
                        <a href="court-rental.php" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </form>

            <!-- COURT CARDS & HOURLY BUTTONS -->
            <?php
            $hasCourts = false;
            while($c = sqlsrv_fetch_array($courtsRes, SQLSRV_FETCH_ASSOC)){
                $hasCourts = true;
                $cid = $c['court_id'];
                if(!empty($c['photo_url'])){
                    $img = $c['photo_url'];
                } else {
                    $img = 'https://images.unsplash.com/photo-1595435934249-5df7ed86e1c0?auto=format&fit=crop&w=800&q=80';
                }
            ?>
            <div class="card shadow-sm mb-4">
                <div class="row g-0">
                    <div class="col-md-4">
                        <img src="<?php echo $img; ?>" alt="Venue Photo" class="court-img h-100 rounded-start">
                    </div>
                    <div class="col-md-8">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
                                <div>
                                    <h4 class="fw-bold mb-0"><?php echo $c['venue_name']; ?> - <?php echo $c['court_name']; ?></h4>
                                    <p class="small text-muted mb-1"><?php echo $c['location_text']; ?> (<?php echo $c['city']; ?>)</p>
                                    <p class="small text-muted mb-1">Surface: <?php echo $c['surface_type']; ?> | Hours: <?php echo $c['opening_time']; ?> - <?php echo $c['closing_time']; ?></p>
                                </div>
                                <span class="badge bg-success fs-6">P<?php echo number_format($c['hourly_rate'], 2); ?>/hr</span>
                            </div>

                            <p class="small mb-3"><?php echo $c['description']; ?></p>

                            <div class="row g-2">
                                <?php
                                // Generate every 1-hour slot from venue opening_time to closing_time
                                $openHour = (int)substr($c['opening_time'], 0, 2);
                                $closeHour = (int)substr($c['closing_time'], 0, 2);

                                for($h = $openHour; $h < $closeHour; $h++){
                                    $st = str_pad($h, 2, "0", STR_PAD_LEFT) . ":00";
                                    $et = str_pad($h + 1, 2, "0", STR_PAD_LEFT) . ":00";

                                    // Check if booked, blocked, or used by open play
                                    $chkBook = sqlsrv_query($connect, "SELECT booking_id FROM court_bookings WHERE court_id = '$cid' AND CAST(booking_date AS DATE) = '$selectedDate' AND CAST(status AS VARCHAR(20)) = 'confirmed' AND LEFT(CAST(start_time AS VARCHAR(20)), 5) < '$et' AND LEFT(CAST(end_time AS VARCHAR(20)), 5) > '$st'");
                                    $chkBlock = sqlsrv_query($connect, "SELECT blocked_id, reason FROM blocked_slots WHERE court_id = '$cid' AND CAST(block_date AS DATE) = '$selectedDate' AND LEFT(CAST(start_time AS VARCHAR(20)), 5) < '$et' AND LEFT(CAST(end_time AS VARCHAR(20)), 5) > '$st'");
                                    $chkOP = sqlsrv_query($connect, "SELECT session_id FROM open_play_sessions WHERE court_id = '$cid' AND CAST(session_date AS DATE) = '$selectedDate' AND CAST(status AS VARCHAR(20)) IN ('open','full') AND LEFT(CAST(start_time AS VARCHAR(20)), 5) < '$et' AND LEFT(CAST(end_time AS VARCHAR(20)), 5) > '$st'");

                                    $isBooked = sqlsrv_fetch_array($chkBook, SQLSRV_FETCH_ASSOC);
                                    $isBlocked = sqlsrv_fetch_array($chkBlock, SQLSRV_FETCH_ASSOC);
                                    $isOP = sqlsrv_fetch_array($chkOP, SQLSRV_FETCH_ASSOC);

                                    $dispTime = date("g:i A", strtotime($st));
                                ?>
                                <div class="col-6 col-sm-4 col-lg-3">
                                    <?php if($isBooked || $isBlocked || $isOP){ ?>
                                        <button class="btn btn-danger btn-sm w-100" disabled>
                                            <?php echo $dispTime; ?><br>
                                            <small>
                                                <?php
                                                if($isBlocked){
                                                    echo 'BLOCKED (' . $isBlocked['reason'] . ')';
                                                } elseif($isOP){
                                                    echo 'OPEN PLAY';
                                                } else {
                                                    echo 'BOOKED';
                                                }
                                                ?>
                                            </small>
                                        </button>
                                    <?php } else { ?>
                                        <button type="button" class="btn btn-outline-success btn-sm w-100"
                                                data-bs-toggle="modal" data-bs-target="#bookModal"
                                                onclick="openModal('<?php echo $cid; ?>', '<?php echo addslashes($c['venue_name'] . ' - ' . $c['court_name']); ?>', '<?php echo $selectedDate; ?>', '<?php echo $st; ?>', '<?php echo $c['hourly_rate']; ?>')">
                                            <?php echo $dispTime; ?><br><small class="fw-bold">OPEN</small>
                                        </button>
                                    <?php } ?>
                                </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php } ?>

            <?php if(!$hasCourts){ ?>
                <div class="card p-4 text-center">
                    <h5 class="fw-bold">No Venues or Courts Found</h5>
                    <p class="text-muted mb-0">Try clearing the search filter, or log in as an Admin to add a Venue and Court first.</p>
                </div>
            <?php } ?>
        </div>
    </section>

    <!-- BOOKING MODAL -->
    <div class="modal fade" id="bookModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Confirm Court Booking</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="court_id" id="mCourtId">
                    <input type="hidden" name="booking_date" id="mDate">
                    <input type="hidden" name="start_time" id="mStart">
                    <input type="hidden" id="mRate">

                    <p class="mb-1"><strong>Court:</strong> <span id="lblCourt"></span></p>
                    <p class="mb-1"><strong>Date:</strong> <span id="lblDate"></span></p>
                    <p class="mb-3"><strong>Start Time:</strong> <span id="lblStart"></span></p>

                    <div class="mb-3">
                        <label class="form-label">Duration (Hours)</label>
                        <select name="duration" id="mDur" class="form-select" onchange="calcTotal()">
                            <option value="1">1 Hour</option>
                            <option value="2">2 Hours</option>
                            <option value="3">3 Hours</option>
                        </select>
                    </div>
                    <h5 class="text-success fw-bold mb-0">Total Amount: P<span id="lblTotal">0.00</span></h5>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="book_court" class="btn btn-success">Confirm Booking</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openModal(id, name, dt, st, rate) {
        document.getElementById('mCourtId').value = id;
        document.getElementById('mDate').value = dt;
        document.getElementById('mStart').value = st;
        document.getElementById('mRate').value = rate;
        document.getElementById('lblCourt').innerText = name;
        document.getElementById('lblDate').innerText = dt;
        document.getElementById('lblStart').innerText = st;
        document.getElementById('mDur').value = 1;
        calcTotal();
    }
    function calcTotal() {
        var r = parseFloat(document.getElementById('mRate').value);
        var d = parseInt(document.getElementById('mDur').value);
        document.getElementById('lblTotal').innerText = (r * d).toFixed(2);
    }
    </script>

    <!-- FOOTER -->
    <footer class="text-center py-4">
        <p class="mb-0">&copy; 2026 Dink Different | Pickleball Hub &amp; Community</p>
    </footer>
  </body>
</html>