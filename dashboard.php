<?php //opening tag
session_start();

// Protect page: redirect to login if user is not logged in
if(!isset($_SESSION['user_id'])){
    echo "<script>alert('Please login to access your dashboard.'); window.location.href='login.html';</script>";
    exit();
}

if(!isset($_SESSION['user_id'])){
    header("Location: login.html");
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

$userId = $_SESSION['user_id'];
$msg = "";

// 1. UPDATE PROFILE & AVATAR
if(isset($_POST['save_profile'])){
    $fullName = $_POST['full_name'];
    $skill = $_POST['skill_level'];
    $pref = $_POST['preferred_sports'];
    $bio = $_POST['bio'];

    sqlsrv_query($connect, "UPDATE users SET full_name = '$fullName', updated_at = GETDATE() WHERE user_id = '$userId'");
    $_SESSION['full_name'] = $fullName;

    if(!empty($_FILES['avatar']['name'])){
        $destination = "uploads/";
        $filename = time() . "_" . basename($_FILES['avatar']['name']);
        $targetFilePath = $destination . $filename;
        $allowfile = array('jpg', 'png', 'jpeg');
        $filetype = pathinfo($targetFilePath, PATHINFO_EXTENSION);

        if(in_array(strtolower($filetype), $allowfile)){
            if(move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFilePath)){
                sqlsrv_query($connect, "UPDATE player_profiles SET avatar_url = '$targetFilePath' WHERE user_id = '$userId'");
            }
        }
    }

    sqlsrv_query($connect, "UPDATE player_profiles SET skill_level = '$skill', preferred_sports = '$pref', bio = '$bio', updated_at = GETDATE() WHERE user_id = '$userId'");
    $msg = "<div class='alert alert-success'>Profile updated!</div>";
}

// 2. CANCEL COURT BOOKING
if(isset($_POST['cancel_booking'])){
    $bid = $_POST['booking_id'];
    sqlsrv_query($connect, "UPDATE court_bookings SET status = 'cancelled' WHERE booking_id = '$bid' AND user_id = '$userId'");
    sqlsrv_query($connect, "UPDATE activity_receipts SET payment_status = 'refunded' WHERE activity_type = 'court_rental' AND reference_id = '$bid'");
    $msg = "<div class='alert alert-info'>Booking cancelled.</div>";
}

// Fetch user & player profile
$uRes = sqlsrv_query($connect, "SELECT u.*, p.* FROM users u INNER JOIN player_profiles p ON u.user_id = p.user_id WHERE u.user_id = '$userId'");
$prof = sqlsrv_fetch_array($uRes, SQLSRV_FETCH_ASSOC);

// Fetch joined open plays
$opRes = sqlsrv_query($connect, "SELECT r.*, ops.title, ops.session_date, ops.start_time, ops.end_time, v.venue_name
                                 FROM open_play_registrations r
                                 INNER JOIN open_play_sessions ops ON r.session_id = ops.session_id
                                 INNER JOIN venues v ON ops.venue_id = v.venue_id
                                 WHERE r.user_id = '$userId' ORDER BY ops.session_date DESC");

// Fetch court bookings
$bkRes = sqlsrv_query($connect, "SELECT cb.*, c.court_name, v.venue_name
                                 FROM court_bookings cb
                                 INNER JOIN courts c ON cb.court_id = c.court_id
                                 INNER JOIN venues v ON c.venue_id = v.venue_id
                                 WHERE cb.user_id = '$userId' ORDER BY cb.booking_date DESC");

// Fetch receipts
$rcRes = sqlsrv_query($connect, "SELECT * FROM activity_receipts WHERE user_id = '$userId' ORDER BY issued_at DESC");
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Dink Different</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=3">
  </head>
  <body>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">Dink Different</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="open-plays.php">Open Plays</a></li>
                    <li class="nav-item"><a class="nav-link" href="court-rental.php">Court Rental</a></li>
                    <li class="nav-item"><a class="nav-link" href="rankings.php">Rankings</a></li>
                    <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <?php echo $msg; ?>
            <div class="row g-4">
                <!-- PROFILE COLUMN -->
                <div class="col-lg-4">
                    <div class="card p-3 text-center shadow-sm">
                        <img src="<?php echo !empty($prof['avatar_url']) ? $prof['avatar_url'] : 'https://placehold.co/120x120?text=PLAYER'; ?>" class="avatar-img mx-auto mb-2" alt="Avatar">
                        <h5 class="text-success fw-bold mb-0">HELLO <?php echo strtoupper($prof['full_name']); ?>!</h5>
                        <p class="small text-muted mb-2"><?php echo $prof['skill_level']; ?> &bull; <?php echo $prof['ranking_points']; ?> pts (<?php echo $prof['matches_played']; ?> matches)</p>

                        <form method="POST" enctype="multipart/form-data" class="text-start border-top pt-3">
                            <h6 class="fw-bold">Edit Profile</h6>
                            <div class="mb-2">
                                <label class="form-label small">Full Name</label>
                                <input type="text" name="full_name" class="form-control form-control-sm" value="<?php echo $prof['full_name']; ?>" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Skill Level</label>
                                <select name="skill_level" class="form-select form-select-sm">
                                    <option value="Beginner" <?php if($prof['skill_level']=='Beginner') echo 'selected'; ?>>Beginner</option>
                                    <option value="Intermediate" <?php if($prof['skill_level']=='Intermediate') echo 'selected'; ?>>Intermediate</option>
                                    <option value="Advanced" <?php if($prof['skill_level']=='Advanced') echo 'selected'; ?>>Advanced</option>
                                    <option value="Pro" <?php if($prof['skill_level']=='Pro') echo 'selected'; ?>>Pro</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Preferred Sports</label>
                                <input type="text" name="preferred_sports" class="form-control form-control-sm" value="<?php echo $prof['preferred_sports']; ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">Bio</label>
                                <textarea name="bio" class="form-control form-control-sm" rows="2"><?php echo $prof['bio']; ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Change Photo</label>
                                <input type="file" name="avatar" class="form-control form-control-sm">
                            </div>
                            <button type="submit" name="save_profile" class="btn btn-success btn-sm w-100">Save Profile</button>
                        </form>
                    </div>
                </div>

                <!-- TABLES COLUMN -->
                <div class="col-lg-8">
                    <!-- MY OPEN PLAYS -->
                    <div class="card p-3 mb-4 shadow-sm">
                        <h5 class="fw-bold mb-3">My Upcoming &amp; Joined Open Plays</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="table-success">
                                    <tr><th>Title</th><th>Venue</th><th>Date &amp; Time</th><th>Slots</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php while($op = sqlsrv_fetch_array($opRes, SQLSRV_FETCH_ASSOC)){ ?>
                                    <tr>
                                        <td><?php echo $op['title']; ?></td>
                                        <td><?php echo $op['venue_name']; ?></td>
                                        <td><?php echo $op['session_date']->format('M d, Y'); ?> (<?php echo $op['start_time']; ?>-<?php echo $op['end_time']; ?>)</td>
                                        <td><?php echo $op['slots_reserved']; ?></td>
                                        <td><?php echo strtoupper($op['status']); ?></td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- MY COURT BOOKINGS -->
                    <div class="card p-3 mb-4 shadow-sm">
                        <h5 class="fw-bold mb-3">My Court Bookings</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="table-success">
                                    <tr><th>Court</th><th>Date &amp; Time</th><th>Amount</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                    <?php while($bk = sqlsrv_fetch_array($bkRes, SQLSRV_FETCH_ASSOC)){ ?>
                                    <tr>
                                        <td><?php echo $bk['venue_name'] . ' - ' . $bk['court_name']; ?></td>
                                        <td><?php echo $bk['booking_date']->format('M d, Y'); ?> (<?php echo $bk['start_time']; ?>-<?php echo $bk['end_time']; ?>)</td>
                                        <td>P<?php echo number_format($bk['total_amount'], 2); ?></td>
                                        <td><?php echo strtoupper($bk['status']); ?></td>
                                        <td>
                                            <?php if($bk['status'] == 'confirmed'){ ?>
                                                <form method="POST">
                                                    <input type="hidden" name="booking_id" value="<?php echo $bk['booking_id']; ?>">
                                                    <button type="submit" name="cancel_booking" class="btn btn-danger btn-sm">Cancel</button>
                                                </form>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- RECEIPTS HISTORY -->
                    <div class="card p-3 shadow-sm">
                        <h5 class="fw-bold mb-3">Play History &amp; Activity Receipts</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="table-success">
                                    <tr><th>Receipt Code</th><th>Activity</th><th>Venue</th><th>Date</th><th>Paid</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php while($rc = sqlsrv_fetch_array($rcRes, SQLSRV_FETCH_ASSOC)){ ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo $rc['receipt_code']; ?></td>
                                        <td><?php echo $rc['activity_title']; ?></td>
                                        <td><?php echo $rc['venue_name']; ?></td>
                                        <td><?php echo $rc['activity_date']->format('M d, Y'); ?></td>
                                        <td>P<?php echo number_format($rc['amount_paid'], 2); ?></td>
                                        <td><?php echo strtoupper($rc['payment_status']); ?></td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="text-center py-4">
        <p class="mb-0">&copy; 2026 Dink Different | Pickleball Hub &amp; Community</p>
    </footer>
  </body>
</html>