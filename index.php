<?php //opening tag
session_start();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dink Different</title>
    <!-- Bootstrap 5.2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Separate External CSS File -->
    <link rel="stylesheet" href="style.css?v=3">
  </head>

  <body>
    <!-- Bootstrap 5.2 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                Dink Different
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="open-plays.php">Open Plays</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="court-rental.php">Court Rental</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="rankings.php">Rankings</a>
                    </li>

                    <?php if(isset($_SESSION['user_id'])){ ?>
                        <!-- Show Dashboard & Logout ONLY when logged in -->
                        <li class="nav-item">
                            <a class="nav-link fw-bold" href="<?php echo ($_SESSION['role']=='admin') ? 'admin.php' : 'dashboard.php'; ?>">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php } else { ?>
                        <!-- Show Login & Register ONLY when logged out -->
                        <li class="nav-item">
                            <a class="nav-link" href="login.html">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.html">Register</a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- HERO / HOME SECTION -->
    <header id="home" class="hero py-5 border-bottom bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <h1 class="display-5 fw-bold">Think Different. Dink Different</h1>
                    <p class="lead"> "Think outside the box—just make sure your shots stay inside the lines. Master your game, rule the rankings, and book your next court session in seconds."</p>
                    <a href="open-plays.php" class="btn btn-success btn-lg me-2">Open Plays</a>
                    <a href="court-rental.php" class="btn btn-outline-success btn-lg me-2">Court Rental</a>

                    <?php if(!isset($_SESSION['user_id'])){ ?>
                        <a href="register.html" class="btn btn-dark btn-lg">Register Now</a>
                    <?php } else { ?>
                        <a href="<?php echo ($_SESSION['role']=='admin') ? 'admin.php' : 'dashboard.php'; ?>" class="btn btn-dark btn-lg">Go to My Dashboard</a>
                    <?php } ?>
                </div>
                <div class="col-lg-5 d-flex justify-content-center align-items-center mt-4 mt-lg-0">
                    <img src="uploads/dink_different_logo.jpg" alt="dink_different_logo" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </header>

    <!-- FEATURED OPEN PLAYS PREVIEW -->
    <section id="openplays" class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold mb-0">Featured Open Plays</h2>
                <a href="open-plays.php" class="btn btn-outline-success">View Live Open Plays</a>
            </div>

            <div class="row g-4">
                <!-- CARD 1 -->
                <div class="col-12 col-md-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h4>Silang Pickleball Center</h4>
                            <p class="text-muted">Emilio Aguinaldo Highway, Silang, Cavite</p>
                            <ul>
                                <li>3 Courts</li>
                                <li>P200.00 - P350.00</li>
                            </ul>
                            <a href="open-plays.php" class="btn btn-success w-100">JOIN GAME</a>
                        </div>
                    </div>
                </div>

                <!-- CARD 2 -->
                <div class="col-12 col-md-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h4>Amadeo PickleGrove</h4>
                            <p class="text-muted">Pangil, Amadeo, Cavite</p>
                            <ul>
                                <li>3 Courts</li>
                                <li>P200.00</li>
                            </ul>
                            <a href="open-plays.php" class="btn btn-success w-100">JOIN GAME</a>
                        </div>
                    </div>
                </div>

                <!-- CARD 3 -->
                <div class="col-12 col-md-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h4>Baseline Pickleball Club</h4>
                            <p class="text-muted">Tagaytay, Cavite</p>
                            <ul>
                                <li>3 Courts</li>
                                <li>P350.00</li>
                            </ul>
                            <a href="open-plays.php" class="btn btn-success w-100">JOIN GAME</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FEATURED COURTS PREVIEW -->
    <section id="courts" class="py-5 bg-light border-top">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold mb-0">Featured Courts</h2>
                <a href="court-rental.php" class="btn btn-outline-success">Check Court Schedule</a>
            </div>

            <div class="row g-4">
                <div class="col-12 col-md-4">
                    <div class="card shadow-sm h-100">
                        <img src="uploads/silang pickleball center.jpg" alt="Silang Pickleball Center" class="court-img">
                        <div class="card-body">
                            <h4>Silang Pickleball Center</h4>
                            <p class="text-muted">Emilio Aguinaldo Highway, Silang, Cavite</p>
                            <a href="court-rental.php" class="btn btn-success w-100">Book Court</a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card shadow-sm h-100">
                        <img src="uploads/amadeo picklegrove.jpeg" alt="Amadeo PickleGrove" class="court-img">
                        <div class="card-body">
                            <h4>Amadeo PickleGrove</h4>
                            <p class="text-muted">Pangil, Amadeo, Cavite</p>
                            <a href="court-rental.php" class="btn btn-success w-100">Book Court</a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card shadow-sm h-100">
                        <img src="uploads/baseline-pickleball-club.jpeg" alt="Baseline Pickleball Club" class="court-img">
                        <div class="card-body">
                            <h4>Baseline Pickleball Club</h4>
                            <p class="text-muted">Tagaytay, Cavite</p>
                            <a href="court-rental.php" class="btn btn-success w-100">Book Court</a>
                        </div>
                    </div>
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