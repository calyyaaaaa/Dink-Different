<?php //opening tag
session_start();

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

// 1. JOIN OPEN PLAY ACTION
if(isset($_POST['join_game'])){
    if(!isset($_SESSION['user_id'])){
        echo "<script>alert('Please login first to join an Open Play!'); window.location.href='login.html';</script>";
        exit();
    }

    $userId = $_SESSION['user_id'];
    $sessionId = $_POST['session_id'];
    $slots = $_POST['slots_reserved'];

    // Fetch session and venue info
    $sqlSession = "SELECT ops.*, v.venue_name FROM open_play_sessions ops INNER JOIN venues v ON ops.venue_id = v.venue_id WHERE ops.session_id = '$sessionId'";
    $resSession = sqlsrv_query($connect, $sqlSession);
    $session = sqlsrv_fetch_array($resSession, SQLSRV_FETCH_ASSOC);

    if($session && $session['available_slots'] >= $slots && $session['status'] == 'open'){
        // Check if player already has a registration row for this session
        $sqlCheck = "SELECT * FROM open_play_registrations WHERE session_id = '$sessionId' AND user_id = '$userId'";
        $resCheck = sqlsrv_query($connect, $sqlCheck);
        $existing = sqlsrv_fetch_array($resCheck, SQLSRV_FETCH_ASSOC);

        if($existing && $existing['status'] == 'joined'){
            $msg = "<div class='alert alert-warning'>You already joined this session!</div>";
        }
        else{
            $totalAmount = $slots * $session['price_per_slot'];

            if($existing && $existing['status'] == 'left'){
                // Update previous left record back to joined
                $regId = $existing['registration_id'];
                $sqlUpd = "UPDATE open_play_registrations SET slots_reserved = '$slots', total_amount = '$totalAmount', status = 'joined', joined_at = GETDATE() WHERE registration_id = '$regId'";
                sqlsrv_query($connect, $sqlUpd);
            }
            else{
                // Insert new registration row
                $sqlIns = "INSERT INTO open_play_registrations(session_id, user_id, slots_reserved, total_amount, status, joined_at)
                           VALUES('$sessionId', '$userId', '$slots', '$totalAmount', 'joined', GETDATE())";
                $resIns = sqlsrv_query($connect, $sqlIns);
                if($resIns == false){
                    die(print_r(sqlsrv_errors(),true));
                }

                // Get registration_id
                $maxReg = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT MAX(registration_id) AS rid FROM open_play_registrations"));
                $regId = $maxReg['rid'];
            }

            // Subtract reserved slots from available_slots
            $newAvail = $session['available_slots'] - $slots;
            $newStatus = ($newAvail <= 0) ? 'full' : 'open';
            sqlsrv_query($connect, "UPDATE open_play_sessions SET available_slots = '$newAvail', status = '$newStatus' WHERE session_id = '$sessionId'");

            // Insert digital receipt into activity_receipts
            $receiptCode = "DD-OP-" . date('Ymd') . "-" . rand(1000, 9999);
            $actTitle = $session['title'];
            $vName = $session['venue_name'];
            $actDate = $session['session_date']->format('Y-m-d');

            $sqlRec = "INSERT INTO activity_receipts(receipt_code, user_id, activity_type, reference_id, activity_title, venue_name, activity_date, amount_paid, payment_status, issued_at)
                       VALUES('$receiptCode', '$userId', 'open_play', '$regId', '$actTitle', '$vName', '$actDate', '$totalAmount', 'paid', GETDATE())";
            sqlsrv_query($connect, $sqlRec);

            $msg = "<div class='alert alert-success'>Successfully joined! Receipt Code: <strong>$receiptCode</strong></div>";
        }
    }
    else{
        $msg = "<div class='alert alert-danger'>Not enough slots available.</div>";
    }
}

// 2. LEAVE OPEN PLAY ACTION
if(isset($_POST['leave_game']) && isset($_SESSION['user_id'])){
    $userId = $_SESSION['user_id'];
    $sessionId = $_POST['session_id'];

    $resReg = sqlsrv_query($connect, "SELECT * FROM open_play_registrations WHERE session_id = '$sessionId' AND user_id = '$userId' AND status = 'joined'");
    $reg = sqlsrv_fetch_array($resReg, SQLSRV_FETCH_ASSOC);

    if($reg){
        $regId = $reg['registration_id'];
        $slotsBack = $reg['slots_reserved'];

        sqlsrv_query($connect, "UPDATE open_play_registrations SET status = 'left' WHERE registration_id = '$regId'");
        sqlsrv_query($connect, "UPDATE open_play_sessions SET available_slots = available_slots + '$slotsBack', status = 'open' WHERE session_id = '$sessionId'");
        sqlsrv_query($connect, "UPDATE activity_receipts SET payment_status = 'refunded' WHERE activity_type = 'open_play' AND reference_id = '$regId'");

        $msg = "<div class='alert alert-info'>You left the session and your slots were released.</div>";
    }
}

// 3. SEARCH & FILTER PARAMETERS (CAST used because columns are nvarchar(MAX))
$city = "";
$skill = "";
$date = "";

$sql = "SELECT ops.*, v.venue_name, v.city, c.court_name, u.full_name AS host_name
        FROM open_play_sessions ops
        INNER JOIN venues v ON ops.venue_id = v.venue_id
        LEFT JOIN courts c ON ops.court_id = c.court_id
        INNER JOIN users u ON ops.created_by = u.user_id
        WHERE ops.status IN ('open', 'full')";

if(isset($_GET['city']) && $_GET['city'] != ""){
    $city = $_GET['city'];
    $sql .= " AND (CAST(v.city AS VARCHAR(100)) LIKE '%$city%' OR CAST(v.venue_name AS VARCHAR(150)) LIKE '%$city%')";
}
if(isset($_GET['skill']) && $_GET['skill'] != ""){
    $skill = $_GET['skill'];
    $sql .= " AND CAST(ops.skill_level AS VARCHAR(30)) = '$skill'";
}
if(isset($_GET['date']) && $_GET['date'] != ""){
    $date = $_GET['date'];
    $sql .= " AND ops.session_date = '$date'";
}

$sql .= " ORDER BY ops.session_date ASC";
$result = sqlsrv_query($connect, $sql);
if($result == false){
    die(print_r(sqlsrv_errors(),true));
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Open Plays - Dink Different</title>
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
                    <li class="nav-item"><a class="nav-link active" href="open-plays.php">Open Plays</a></li>
                    <li class="nav-item"><a class="nav-link" href="court-rental.php">Court Rental</a></li>
                    <li class="nav-item"><a class="nav-link" href="rankings.php">Rankings</a></li>
                    <?php if(isset($_SESSION['user_id'])){ ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo ($_SESSION['role']=='admin') ? 'admin.php' : 'dashboard.php'; ?>">Dashboard</a></li>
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
            <h2 class="fw-bold mb-3">Pickleball Open Plays</h2>
            <?php echo $msg; ?>

            <!-- SEARCH & FILTER FORM -->
            <form method="GET" class="card p-3 mb-4 shadow-sm">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="city" class="form-control" placeholder="Search City or Venue..." value="<?php echo $city; ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="skill" class="form-select">
                            <option value="">All Skill Levels</option>
                            <option value="All Levels" <?php if($skill=='All Levels') echo 'selected'; ?>>All Levels</option>
                            <option value="Beginner" <?php if($skill=='Beginner') echo 'selected'; ?>>Beginner</option>
                            <option value="Intermediate" <?php if($skill=='Intermediate') echo 'selected'; ?>>Intermediate</option>
                            <option value="Advanced" <?php if($skill=='Advanced') echo 'selected'; ?>>Advanced</option>
                            <option value="Pro" <?php if($skill=='Pro') echo 'selected'; ?>>Pro</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="date" name="date" class="form-control" value="<?php echo $date; ?>">
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-success w-100">Filter</button>
                        <a href="open-plays.php" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </form>

            <!-- OPEN PLAY CARDS -->
            <div class="row g-4">
                <?php
                $hasData = false;
                while($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)){
                    $hasData = true;
                    $sid = $row['session_id'];

                    // Fetch registered players roster for this session
                    $sqlRoster = "SELECT u.full_name, r.slots_reserved, r.user_id
                                  FROM open_play_registrations r
                                  INNER JOIN users u ON r.user_id = u.user_id
                                  WHERE r.session_id = '$sid' AND r.status = 'joined'";
                    $resRoster = sqlsrv_query($connect, $sqlRoster);
                    $rosterNames = "";
                    $rosterCount = 0;
                    $alreadyJoined = false;

                    while($p = sqlsrv_fetch_array($resRoster, SQLSRV_FETCH_ASSOC)){
                        $rosterCount++;
                        $rosterNames .= "<span class='badge bg-secondary me-1'>" . $p['full_name'] . " (" . $p['slots_reserved'] . ")</span>";
                        if(isset($_SESSION['user_id']) && $p['user_id'] == $_SESSION['user_id']){
                            $alreadyJoined = true;
                        }
                    }
                ?>
                <div class="col-12 col-md-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="badge bg-success"><?php echo $row['skill_level']; ?></span>
                                <strong class="text-success">P<?php echo number_format($row['price_per_slot'], 2); ?> / slot</strong>
                            </div>
                            <h4 class="fw-bold"><?php echo $row['title']; ?></h4>
                            <p class="text-muted small mb-2">
                                <?php echo $row['venue_name']; ?> (<?php echo $row['city']; ?>)
                                <?php if(!empty($row['court_name'])) echo " - " . $row['court_name']; ?>
                            </p>
                            <p class="small mb-1"><strong>Date:</strong> <?php echo $row['session_date']->format('M d, Y'); ?> | <strong>Time:</strong> <?php echo $row['start_time']; ?> - <?php echo $row['end_time']; ?></p>
                            <p class="small mb-3"><strong>Available Slots:</strong> <?php echo $row['available_slots']; ?> / <?php echo $row['total_slots']; ?> | <strong>Host:</strong> <?php echo $row['host_name']; ?></p>

                            <!-- ROSTER -->
                            <div class="bg-light p-2 rounded border mb-3">
                                <strong class="small d-block mb-1">Players Joined (<?php echo $rosterCount; ?>):</strong>
                                <?php
                                if($rosterCount == 0){
                                    echo "<span class='small text-muted'>No players yet.</span>";
                                } else {
                                    echo $rosterNames;
                                }
                                ?>
                            </div>

                            <!-- JOIN OR LEAVE BUTTON -->
                            <?php if($alreadyJoined){ ?>
                                <form method="POST">
                                    <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
                                    <button type="submit" name="leave_game" class="btn btn-outline-danger w-100">LEAVE GAME</button>
                                </form>
                            <?php } elseif($row['available_slots'] > 0){ ?>
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
                                    <select name="slots_reserved" class="form-select w-25">
                                        <?php
                                        $maxPick = ($row['available_slots'] < 4) ? $row['available_slots'] : 4;
                                        for($i = 1; $i <= $maxPick; $i++){
                                            echo "<option value='$i'>$i slot</option>";
                                        }
                                        ?>
                                    </select>
                                    <button type="submit" name="join_game" class="btn btn-success w-75">JOIN GAME</button>
                                </form>
                            <?php } else { ?>
                                <button class="btn btn-secondary w-100" disabled>SESSION FULL</button>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <?php } ?>

                <?php if(!$hasData){ ?>
                    <div class="col-12">
                        <div class="card p-4 text-center">
                            <p class="mb-0 text-muted">No Open Play sessions found. Admins can publish sessions in the Admin Page.</p>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="text-center py-4">
        <p class="mb-0">&copy; 2026 Dink Different | Pickleball Hub &amp; Community</p>
    </footer>
  </body>
</html>