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

// Block direct GET access to register.php without submitting the form
if(!isset($_POST['register_btn'])){
    header("Location: register.html");
    exit();
}

// Collect and sanitize form inputs
$fullName = trim($_POST['full_name']);
$email = trim($_POST['email']);
$password = $_POST['password'];
$confirmPassword = $_POST['confirm_password'];
$role = $_POST['role'];
$preferredSports = trim($_POST['preferred_sports']);
$skillLevel = $_POST['skill_level'];
$bio = trim($_POST['bio']);

// 1. Validate required fields
if($fullName == "" || $email == "" || $password == "" || $preferredSports == ""){
    echo "<script>alert('Please fill in all required fields.'); window.location.href='register.html';</script>";
    exit();
}

// 2. Validate password length and confirmation match
if(strlen($password) < 6){
    echo "<script>alert('Password must be at least 6 characters long.'); window.location.href='register.html';</script>";
    exit();
}

if($password != $confirmPassword){
    echo "<script>alert('Passwords do not match!'); window.location.href='register.html';</script>";
    exit();
}

// 3. Validate allowed role values ('player' or 'admin')
if($role != 'player' && $role != 'admin'){
    $role = 'player';
}

// 4. Duplicate account validation using a prepared statement
$sqlCheck = "SELECT user_id FROM users WHERE CAST(email AS VARCHAR(150)) = ?";
$paramsCheck = array($email);
$resCheck = sqlsrv_query($connect, $sqlCheck, $paramsCheck);
if($resCheck == false){
    die(print_r(sqlsrv_errors(),true));
}

if(sqlsrv_fetch_array($resCheck, SQLSRV_FETCH_ASSOC)){
    echo "<script>alert('That email address is already registered! Please login instead.'); window.location.href='register.html';</script>";
    exit();
}

// 5. Hash password securely using PHP password_hash()
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// 6. Insert new user into `users` table using prepared statement
$sqlUser = "INSERT INTO users(full_name, email, password_hash, role, is_active, created_at, updated_at)
            VALUES(?, ?, ?, ?, 1, GETDATE(), GETDATE())";
$paramsUser = array($fullName, $email, $passwordHash, $role);
$resUser = sqlsrv_query($connect, $sqlUser, $paramsUser);
if($resUser == false){
    die(print_r(sqlsrv_errors(),true));
}

// 7. Fetch the newly created user_id
$sqlMax = "SELECT MAX(user_id) AS new_id FROM users";
$resMax = sqlsrv_query($connect, $sqlMax);
$rowMax = sqlsrv_fetch_array($resMax, SQLSRV_FETCH_ASSOC);
$newUserId = $rowMax['new_id'];

// 8. Handle optional profile picture upload
$avatarPath = NULL;
if(isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0 && !empty($_FILES['avatar']['name'])){
    $destination = "uploads/";
    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
    $allowfile = array('jpg', 'png', 'jpeg');

    if(in_array($ext, $allowfile)){
        $filename = "avatar_" . $newUserId . "_" . time() . "." . $ext;
        $targetFilePath = $destination . $filename;
        if(move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFilePath)){
            $avatarPath = $targetFilePath;
        }
    }
}

// 9. Insert initial profile record into `player_profiles` table using prepared statement
$bioValue = ($bio != "") ? $bio : NULL;
$sqlProfile = "INSERT INTO player_profiles(user_id, avatar_url, preferred_sports, skill_level, ranking_points, matches_played, bio, updated_at)
               VALUES(?, ?, ?, ?, 0, 0, ?, GETDATE())";
$paramsProfile = array($newUserId, $avatarPath, $preferredSports, $skillLevel, $bioValue);
$resProfile = sqlsrv_query($connect, $sqlProfile, $paramsProfile);

if($resProfile == false){
    die(print_r(sqlsrv_errors(),true));
}
else{
    echo "<script>alert('Account created successfully! Please login.'); window.location.href='login.html';</script>";
    exit();
}
?>