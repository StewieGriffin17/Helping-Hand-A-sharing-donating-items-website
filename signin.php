<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "user_auth";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['your_pass'];

    $sql = "SELECT * FROM users WHERE email=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            // Start the session and redirect to dashboard
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            header("Location: dashboard.php"); // Redirect to dashboard
            exit(); // Ensure no further code is executed
        } else {
            // Invalid password, redirect to signin.html with error
            header("Location: signin.html?error=invalid_password");
            exit();
        }
    } else {
        // No user found with the provided email, redirect to signin.html with error
        header("Location: signin.html?error=no_user_found");
        exit();
    }
    $stmt->close();
}
$conn->close();
?>
