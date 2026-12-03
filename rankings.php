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

// Fetch players ordered by ranking points
$sql = "SELECT u.full_name, p.avatar_url, p.skill_level, p.ranking_points, p.matches_played
        FROM player_profiles p
        INNER JOIN users u ON p.user_id = u.user_id
        WHERE CAST(u.role AS VARCHAR(20)) = 'player' AND u.is_active = 1
        ORDER BY p.ranking_points DESC, p.matches_played DESC";
$result = sqlsrv_query($connect, $sql);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rankings - Dink Different</title>
    <!-- Bootstrap 5.2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- External CSS -->
    <link rel="stylesheet" href="style.css?v=3">
  </head>
  <body>
    <!-- Bootstrap 5.2 JS Bundle -->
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
                    <li class="nav-item"><a class="nav-link" href="court-rental.php">Court Rental</a></li>
                    <li class="nav-item"><a class="nav-link active" href="rankings.php">Rankings</a></li>
                    <?php if(isset($_SESSION['user_id'])){ ?>
                        <li class="nav-item"><a class="nav-link fw-bold" href="dashboard.php">Dashboard</a></li>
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
            <h2 class="fw-bold mb-3">Player Rankings</h2>
            <div class="card p-3 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-success">
                            <tr><th>Rank</th><th>Player</th><th>Skill Level</th><th>Matches Played</th><th>Points</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $position = 0;      // Counts total rows processed
                            $rank = 0;          // Displayed rank number
                            $prevPoints = -1;   // Stores previous player's points to check for ties

                            while($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)){
                                $position++;

                                // Keep the same rank if points equal the previous player's points
                                if($row['ranking_points'] != $prevPoints){
                                    $rank = $position;
                                    $prevPoints = $row['ranking_points'];
                                }

                                if(!empty($row['avatar_url'])){
                                    $avatar = $row['avatar_url'];
                                } else {
                                    $avatar = 'https://placehold.co/60x60?text=P';
                                }
                            ?>
                            <tr>
                                <td class="fw-bold">#<?php echo $rank; ?></td>
                                <td>
                                    <img src="<?php echo $avatar; ?>" class="avatar-sm me-2" alt="Avatar">
                                    <?php echo $row['full_name']; ?>
                                </td>
                                <td><?php echo $row['skill_level']; ?></td>
                                <td><?php echo $row['matches_played']; ?></td>
                                <td class="fw-bold text-success"><?php echo $row['ranking_points']; ?></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="text-center py-4">
        <h5>Follow Dink Different</h5>
        <a href="https://facebook.com"><i class="fab fa-facebook"></i></a>
        <a href="https://instagram.com"><i class="fab fa-instagram"></i></a>
        <p class="mt-3 mb-0">&copy; 2026 Dink Different | Pickleball Hub &amp; Community</p>
    </footer>
  </body>
</html>