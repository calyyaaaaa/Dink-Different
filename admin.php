<?php //opening tag
session_start();

// Protect admin page: require both login and 'admin' role
if(!isset($_SESSION['user_id'])){
    echo "<script>alert('Please login first.'); window.location.href='login.html';</script>";
    exit();
}
if($_SESSION['role'] != 'admin'){
    echo "<script>alert('Access denied: Administrators only.'); window.location.href='dashboard.php';</script>";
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

$adminId = $_SESSION['user_id'];
$msg = "";

// 1. ADD VENUE (Owned by logged-in admin via owner_id)
if(isset($_POST['add_venue'])){
    $vName = $_POST['venue_name'];
    $loc = $_POST['location_text'];
    $city = $_POST['city'];
    $desc = $_POST['description'];
    $openT = $_POST['opening_time'];
    $closeT = $_POST['closing_time'];

    $photo = "";
    if(!empty($_FILES['photo']['name'])){
        $target = "uploads/venue_" . time() . "_" . basename($_FILES['photo']['name']);
        if(move_uploaded_file($_FILES['photo']['tmp_name'], $target)){
            $photo = $target;
        }
    }

    $sql = "INSERT INTO venues(owner_id, venue_name, location_text, city, description, photo_url, opening_time, closing_time, created_at)
            VALUES('$adminId', '$vName', '$loc', '$city', '$desc', '$photo', '$openT', '$closeT', GETDATE())";
    sqlsrv_query($connect, $sql);
    $msg = "<div class='alert alert-success'>Venue added under your admin account!</div>";
}

// 2. CHANGE VENUE PHOTO (Only if this admin owns the venue)
if(isset($_POST['change_venue_photo']) && !empty($_FILES['new_photo']['name'])){
    $vid = $_POST['venue_id'];
    $target = "uploads/venue_" . $vid . "_" . time() . "_" . basename($_FILES['new_photo']['name']);
    if(move_uploaded_file($_FILES['new_photo']['tmp_name'], $target)){
        sqlsrv_query($connect, "UPDATE venues SET photo_url = '$target' WHERE venue_id = '$vid' AND owner_id = '$adminId'");
        $msg = "<div class='alert alert-success'>Venue photo updated!</div>";
    }
}

// 3. ADD COURT (Only to a venue owned by this admin)
if(isset($_POST['add_court'])){
    $vid = $_POST['venue_id'];
    $cName = $_POST['court_name'];
    $sType = $_POST['sport_type'];
    $surf = $_POST['surface_type'];
    $rate = $_POST['hourly_rate'];

    // Verify ownership of venue before inserting court
    $ownCheck = sqlsrv_query($connect, "SELECT venue_id FROM venues WHERE venue_id = '$vid' AND owner_id = '$adminId'");
    if(sqlsrv_fetch_array($ownCheck)){
        $sql = "INSERT INTO courts(venue_id, court_name, sport_type, surface_type, hourly_rate, is_active, created_at)
                VALUES('$vid', '$cName', '$sType', '$surf', '$rate', 1, GETDATE())";
        sqlsrv_query($connect, $sql);
        $msg = "<div class='alert alert-success'>Court added!</div>";
    }
    else{
        $msg = "<div class='alert alert-danger'>You can only add courts to your own venues.</div>";
    }
}

// 4. EDIT COURT (Only if this admin owns the parent venue)
if(isset($_POST['edit_court'])){
    $cid = $_POST['court_id'];
    $cName = $_POST['court_name'];
    $surf = $_POST['surface_type'];
    $rate = $_POST['hourly_rate'];
    $active = $_POST['is_active'];

    $sql = "UPDATE c SET c.court_name = '$cName', c.surface_type = '$surf', c.hourly_rate = '$rate', c.is_active = '$active'
            FROM courts c INNER JOIN venues v ON c.venue_id = v.venue_id
            WHERE c.court_id = '$cid' AND v.owner_id = '$adminId'";
    sqlsrv_query($connect, $sql);
    $msg = "<div class='alert alert-success'>Your court details have been updated!</div>";
}

// 5. DELETE / DEACTIVATE COURT (Only if this admin owns the parent venue)
if(isset($_POST['delete_court'])){
    $cid = $_POST['court_id'];

    // Verify ownership first
    $ownCheck = sqlsrv_query($connect, "SELECT c.court_id FROM courts c INNER JOIN venues v ON c.venue_id = v.venue_id WHERE c.court_id = '$cid' AND v.owner_id = '$adminId'");
    if(sqlsrv_fetch_array($ownCheck)){
        sqlsrv_query($connect, "DELETE FROM blocked_slots WHERE court_id = '$cid'");
        $delRes = sqlsrv_query($connect, "DELETE FROM courts WHERE court_id = '$cid'");
        if($delRes == false){
            sqlsrv_query($connect, "UPDATE courts SET is_active = 0 WHERE court_id = '$cid'");
            $msg = "<div class='alert alert-warning'>Court has existing booking history so it was set to Inactive.</div>";
        } else {
            $msg = "<div class='alert alert-success'>Court removed!</div>";
        }
    }
    else{
        $msg = "<div class='alert alert-danger'>Permission denied: You cannot delete another admin's court.</div>";
    }
}

// 6. BLOCK UNAVAILABLE SLOTS (Only on courts owned by this admin)
if(isset($_POST['block_slot'])){
    $cid = $_POST['court_id'];
    $bDate = $_POST['block_date'];
    $st = $_POST['start_time'];
    $et = $_POST['end_time'];
    $reason = $_POST['reason'];

    $ownCheck = sqlsrv_query($connect, "SELECT c.court_id FROM courts c INNER JOIN venues v ON c.venue_id = v.venue_id WHERE c.court_id = '$cid' AND v.owner_id = '$adminId'");
    if(sqlsrv_fetch_array($ownCheck)){
        sqlsrv_query($connect, "INSERT INTO blocked_slots(court_id, block_date, start_time, end_time, reason, created_by, created_at)
                                VALUES('$cid', '$bDate', '$st', '$et', '$reason', '$adminId', GETDATE())");
        $msg = "<div class='alert alert-warning'>Time slot blocked!</div>";
    }
}

// 7. CREATE OPEN PLAY SESSION
if(isset($_POST['create_op'])){
    $vid = $_POST['venue_id'];
    $cid = !empty($_POST['court_id']) ? "'" . $_POST['court_id'] . "'" : "NULL";
    $title = $_POST['title'];
    $sport = $_POST['sport_type'];
    $skill = $_POST['skill_level'];
    $sDate = $_POST['session_date'];
    $st = $_POST['start_time'];
    $et = $_POST['end_time'];
    $price = $_POST['price_per_slot'];
    $slots = $_POST['total_slots'];

    $sql = "INSERT INTO open_play_sessions(venue_id, court_id, title, sport_type, skill_level, session_date, start_time, end_time, price_per_slot, total_slots, available_slots, status, created_by, created_at)
            VALUES('$vid', $cid, '$title', '$sport', '$skill', '$sDate', '$st', '$et', '$price', '$slots', '$slots', 'open', '$adminId', GETDATE())";
    sqlsrv_query($connect, $sql);
    $msg = "<div class='alert alert-success'>Open Play published!</div>";
}

// 8. COMPLETE OPEN PLAY & AWARD +15 POINTS
if(isset($_POST['complete_op'])){
    $sid = $_POST['session_id'];
    sqlsrv_query($connect, "UPDATE open_play_sessions SET status = 'completed' WHERE session_id = '$sid' AND created_by = '$adminId'");
    $pRes = sqlsrv_query($connect, "SELECT user_id FROM open_play_registrations WHERE session_id = '$sid' AND status = 'joined'");
    while($p = sqlsrv_fetch_array($pRes, SQLSRV_FETCH_ASSOC)){
        $uid = $p['user_id'];
        sqlsrv_query($connect, "UPDATE player_profiles SET ranking_points = ranking_points + 15, matches_played = matches_played + 1, updated_at = GETDATE() WHERE user_id = '$uid'");
    }
    $msg = "<div class='alert alert-success'>Session completed and points awarded!</div>";
}

// Fetch ONLY venues owned by this admin
$myVenues = array();
$vRes = sqlsrv_query($connect, "SELECT * FROM venues WHERE owner_id = '$adminId'");
while($v = sqlsrv_fetch_array($vRes, SQLSRV_FETCH_ASSOC)){
    $myVenues[] = $v;
}

// Fetch ONLY courts owned by this admin
$myCourts = array();
$cRes = sqlsrv_query($connect, "SELECT c.*, v.venue_name FROM courts c INNER JOIN venues v ON c.venue_id = v.venue_id WHERE v.owner_id = '$adminId'");
while($c = sqlsrv_fetch_array($cRes, SQLSRV_FETCH_ASSOC)){
    $myCourts[] = $c;
}

// Fetch ALL courts across all admins (Read-Only overview)
$allCourtsRes = sqlsrv_query($connect, "SELECT c.*, v.venue_name, v.owner_id, u.full_name AS owner_name FROM courts c INNER JOIN venues v ON c.venue_id = v.venue_id INNER JOIN users u ON v.owner_id = u.user_id");

// Fetch open plays created by this admin
$opRes = sqlsrv_query($connect, "SELECT ops.*, v.venue_name FROM open_play_sessions ops INNER JOIN venues v ON ops.venue_id = v.venue_id WHERE ops.created_by = '$adminId' ORDER BY ops.session_date DESC");
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Page - Dink Different</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=3">
  </head>
  <body>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- NAVBAR: Admin stays here or logs out -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <span class="navbar-brand fw-bold">Dink Different - Admin (<?php echo $_SESSION['full_name']; ?>)</span>
            <div class="ms-auto">
                <a href="logout.php" class="btn btn-dark btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <?php echo $msg; ?>

            <div class="row g-4 mb-4">
                <!-- LEFT: MY VENUES -->
                <div class="col-md-6">
                    <div class="card p-3 mb-3 shadow-sm">
                        <h5 class="fw-bold">1. Add My Venue</h5>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="text" name="venue_name" class="form-control form-control-sm mb-2" placeholder="Venue Name (e.g. Silang Pickleball Center)" required>
                            <input type="text" name="location_text" class="form-control form-control-sm mb-2" placeholder="Address" required>
                            <input type="text" name="city" class="form-control form-control-sm mb-2" placeholder="City (e.g. Silang)" required>
                            <textarea name="description" class="form-control form-control-sm mb-2" placeholder="Venue Description"></textarea>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="small">Opening Time</label><input type="time" name="opening_time" class="form-control form-control-sm" value="06:00" required></div>
                                <div class="col-6"><label class="small">Closing Time</label><input type="time" name="closing_time" class="form-control form-control-sm" value="22:00" required></div>
                            </div>
                            <label class="small">Venue Photo</label>
                            <input type="file" name="photo" class="form-control form-control-sm mb-2">
                            <button type="submit" name="add_venue" class="btn btn-success btn-sm w-100">Save My Venue</button>
                        </form>
                    </div>

                    <div class="card p-3 shadow-sm">
                        <h5 class="fw-bold">Change My Venue Photo</h5>
                        <form method="POST" enctype="multipart/form-data">
                            <select name="venue_id" class="form-select form-select-sm mb-2" required>
                                <?php for($i=0; $i<count($myVenues); $i++){ echo "<option value='".$myVenues[$i]['venue_id']."'>".$myVenues[$i]['venue_name']."</option>"; } ?>
                            </select>
                            <input type="file" name="new_photo" class="form-control form-control-sm mb-2" required>
                            <button type="submit" name="change_venue_photo" class="btn btn-dark btn-sm w-100">Update Photo</button>
                        </form>
                    </div>
                </div>

                <!-- RIGHT: ADD MY COURT & BLOCK SLOTS -->
                <div class="col-md-6">
                    <div class="card p-3 mb-3 shadow-sm">
                        <h5 class="fw-bold">2. Add Court to My Venue</h5>
                        <form method="POST">
                            <select name="venue_id" class="form-select form-select-sm mb-2" required>
                                <?php for($i=0; $i<count($myVenues); $i++){ echo "<option value='".$myVenues[$i]['venue_id']."'>".$myVenues[$i]['venue_name']."</option>"; } ?>
                            </select>
                            <input type="text" name="court_name" class="form-control form-control-sm mb-2" placeholder="Court Name (e.g. Court 1)" required>
                            <input type="text" name="sport_type" class="form-control form-control-sm mb-2" value="Pickleball" required>
                            <input type="text" name="surface_type" class="form-control form-control-sm mb-2" placeholder="Surface Type (e.g. Indoor Acrylic)" required>
                            <input type="number" step="0.01" name="hourly_rate" class="form-control form-control-sm mb-2" placeholder="Hourly Rate (P)" required>
                            <button type="submit" name="add_court" class="btn btn-success btn-sm w-100">Add Court</button>
                        </form>
                    </div>

                    <div class="card p-3 shadow-sm">
                        <h5 class="fw-bold">3. Block Hours on My Courts</h5>
                        <form method="POST">
                            <select name="court_id" class="form-select form-select-sm mb-2" required>
                                <?php for($i=0; $i<count($myCourts); $i++){ echo "<option value='".$myCourts[$i]['court_id']."'>".$myCourts[$i]['venue_name']." - ".$myCourts[$i]['court_name']."</option>"; } ?>
                            </select>
                            <input type="date" name="block_date" class="form-control form-control-sm mb-2" required>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><input type="time" name="start_time" class="form-control form-control-sm" required></div>
                                <div class="col-6"><input type="time" name="end_time" class="form-control form-control-sm" required></div>
                            </div>
                            <input type="text" name="reason" class="form-control form-control-sm mb-2" placeholder="Reason (Maintenance / Holiday)" required>
                            <button type="submit" name="block_slot" class="btn btn-warning btn-sm w-100">Block Time Slot</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MANAGE COURTS TABLE (Edit/Delete ONLY if owner_id == current admin) -->
            <div class="card p-3 mb-4 shadow-sm">
                <h5 class="fw-bold mb-3">All Courts Directory (You Can Only Edit/Delete Your Own Courts)</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-success">
                            <tr><th>Venue</th><th>Court</th><th>Owner</th><th>Surface</th><th>Rate/Hr</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php while($cRow = sqlsrv_fetch_array($allCourtsRes, SQLSRV_FETCH_ASSOC)){
                                $isMine = ($cRow['owner_id'] == $adminId);
                            ?>
                            <tr>
                                <td><?php echo $cRow['venue_name']; ?></td>
                                <td><?php echo $cRow['court_name']; ?></td>
                                <td><?php echo $cRow['owner_name']; ?> <?php if($isMine) echo "<span class='badge bg-success'>You</span>"; ?></td>
                                <td><?php echo $cRow['surface_type']; ?></td>
                                <td>P<?php echo number_format($cRow['hourly_rate'], 2); ?></td>
                                <td><?php echo ($cRow['is_active'] == 1) ? 'Active' : 'Inactive'; ?></td>
                                <td>
                                    <?php if($isMine){ ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="court_id" value="<?php echo $cRow['court_id']; ?>">
                                            <input type="text" name="court_name" value="<?php echo $cRow['court_name']; ?>" class="form-control form-control-sm d-inline w-auto" required>
                                            <input type="text" name="surface_type" value="<?php echo $cRow['surface_type']; ?>" class="form-control form-control-sm d-inline w-auto" required>
                                            <input type="number" step="0.01" name="hourly_rate" value="<?php echo $cRow['hourly_rate']; ?>" class="form-control form-control-sm d-inline" style="width:90px;" required>
                                            <select name="is_active" class="form-select form-select-sm d-inline w-auto">
                                                <option value="1" <?php if($cRow['is_active']==1) echo 'selected'; ?>>Active</option>
                                                <option value="0" <?php if($cRow['is_active']==0) echo 'selected'; ?>>Inactive</option>
                                            </select>
                                            <button type="submit" name="edit_court" class="btn btn-primary btn-sm">Update</button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete your court?');">
                                            <input type="hidden" name="court_id" value="<?php echo $cRow['court_id']; ?>">
                                            <button type="submit" name="delete_court" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    <?php } else { ?>
                                        <span class="text-muted small">Managed by <?php echo $cRow['owner_name']; ?></span>
                                    <?php } ?>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- CREATE & MANAGE OPEN PLAYS -->
            <div class="card p-3 shadow-sm">
                <h5 class="fw-bold mb-3">4. Create &amp; Manage My Open Plays</h5>
                <form method="POST" class="row g-2 mb-3">
                    <div class="col-md-3">
                        <select name="venue_id" class="form-select form-select-sm" required>
                            <?php for($i=0; $i<count($myVenues); $i++){ echo "<option value='".$myVenues[$i]['venue_id']."'>".$myVenues[$i]['venue_name']."</option>"; } ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="court_id" class="form-select form-select-sm">
                            <option value="">All / Multiple Courts</option>
                            <?php for($i=0; $i<count($myCourts); $i++){ echo "<option value='".$myCourts[$i]['court_id']."'>".$myCourts[$i]['court_name']."</option>"; } ?>
                        </select>
                    </div>
                    <div class="col-md-3"><input type="text" name="title" class="form-control form-control-sm" placeholder="Session Title" required></div>
                    <div class="col-md-3"><input type="text" name="sport_type" class="form-control form-control-sm" value="Pickleball" required></div>
                    <div class="col-md-2">
                        <select name="skill_level" class="form-select form-select-sm">
                            <option value="All Levels">All Levels</option>
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Advanced">Advanced</option>
                            <option value="Pro">Pro</option>
                        </select>
                    </div>
                    <div class="col-md-2"><input type="date" name="session_date" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input type="time" name="start_time" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input type="time" name="end_time" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input type="number" step="0.01" name="price_per_slot" class="form-control form-control-sm" placeholder="Price (P)" required></div>
                    <div class="col-md-2"><input type="number" name="total_slots" class="form-control form-control-sm" value="16" required></div>
                    <div class="col-12"><button type="submit" name="create_op" class="btn btn-success btn-sm">Publish Open Play</button></div>
                </form>

                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-success">
                        <tr><th>Title</th><th>Venue</th><th>Date</th><th>Slots</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php while($op = sqlsrv_fetch_array($opRes, SQLSRV_FETCH_ASSOC)){ ?>
                        <tr>
                            <td><?php echo $op['title']; ?></td>
                            <td><?php echo $op['venue_name']; ?></td>
                            <td><?php echo $op['session_date']->format('M d, Y'); ?></td>
                            <td><?php echo $op['available_slots'] . '/' . $op['total_slots']; ?></td>
                            <td><?php echo strtoupper($op['status']); ?></td>
                            <td>
                                <?php if($op['status'] != 'completed'){ ?>
                                    <form method="POST">
                                        <input type="hidden" name="session_id" value="<?php echo $op['session_id']; ?>">
                                        <button type="submit" name="complete_op" class="btn btn-success btn-sm">Complete (+15 Pts)</button>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="text-center py-4">
        <p class="mb-0">&copy; 2026 Dink Different | Admin Control Panel</p>
    </footer>
  </body>
</html>