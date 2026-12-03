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

// Block direct GET access without form submission
if(!isset($_POST['login_btn'])){
    header("Location: login.html");
    exit();
}

$email = trim($_POST['email']);
$password = $_POST['password'];

// Validate non-empty inputs
if($email == "" || $password == ""){
    echo "<script>alert('Please enter both email and password.'); window.location.href='login.html';</script>";
    exit();
}

// Query user record using prepared statement
$sql = "SELECT user_id, full_name, email, password_hash, role, is_active FROM users WHERE CAST(email AS VARCHAR(150)) = ?";
$params = array($email);
$result = sqlsrv_query($connect, $sql, $params);
if($result == false){
    die(print_r(sqlsrv_errors(),true));
}

$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

// Verify account exists and password hash matches
if($user && password_verify($password, $user['password_hash'])){
    // Check if account is active
    if($user['is_active'] == 0){
        echo "<script>alert('Your account has been deactivated by an administrator.'); window.location.href='login.html';</script>";
        exit();
    }

    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    // Store authenticated user data in PHP session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    // Redirect user based on role ('admin' vs 'player')
    if($user['role'] == 'admin'){
        header("Location: admin.php");
    }
    else{
        header("Location: dashboard.php");
    }
    exit();
}
else{
    echo "<script>alert('Incorrect email or password!'); window.location.href='login.html';</script>";
    exit();
}
?>