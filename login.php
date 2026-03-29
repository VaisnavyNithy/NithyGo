<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

session_start(); // ✅ START SESSION

include('config.php');

// Check connection
if (!$conn) {
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validate input
    if (empty($email) || empty($password)) {
        echo json_encode([
            "status" => "error",
            "message" => "All fields are required"
        ]);
        exit();
    }

    // Prepare statement
    $stmt = $conn->prepare("SELECT user_id, name, email, password, Role FROM users WHERE email = ?");
    
    if (!$stmt) {
        echo json_encode([
            "status" => "error",
            "message" => "Prepare failed: " . $conn->error
        ]);
        exit();
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            // ✅ STORE SESSION DATA
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['Role'];

            echo json_encode([
                "status" => "success",
                "role" => $user['Role'],
                "name" => $user['name'],
                "user_id" => $user['user_id']
            ]);

        } else {
            echo json_encode([
                "status" => "error",
                "message" => "Invalid password"
            ]);
        }

    } else {
        echo json_encode([
            "status" => "error",
            "message" => "User not found"
        ]);
    }

    $stmt->close();
    $conn->close();

} else {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request method"
    ]);
}
?>
