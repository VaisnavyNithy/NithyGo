<!DOCTYPE html>
<html>
<head>
    <title>NithyGo Travel Planner</title>

    <style>
        body {
            font-family: Arial;
            margin: 0;
            background: #f4f6f9;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #1e3c72;
            padding: 10px 20px;
            color: white;
        }

        .navbar img {
            height: 40px;
            margin-right: 10px;
        }

        .navbar .logo {
            display: flex;
            align-items: center;
            font-size: 20px;
            font-weight: bold;
        }

        .navbar a {
            color: white;
            margin-left: 15px;
            text-decoration: none;
        }

        .navbar a:hover {
            text-decoration: underline;
        }

        .container {
            padding: 20px;
        }
    </style>
</head>

<body>

<div class="navbar">
    <div class="logo">
        <img src="assets/logo.png">
        NithyGo Travel Planner
    </div>

    <div>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="manage_attractions.php">Attractions</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_categories.php">Categories</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
