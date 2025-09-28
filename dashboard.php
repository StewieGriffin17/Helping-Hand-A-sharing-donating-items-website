<?php
session_start();

// Redirect to login if the user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: signin.html");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "user_auth";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Helper function to execute a prepared statement
function execute_query($conn, $sql, $params, $types) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Statement preparation failed: " . $conn->error);
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}

$user_id = $_SESSION['user_id']; // Retrieve user ID from session

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_donation'])) {
    // Collect and sanitize form inputs
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $status = trim($_POST['status']);
    $category = trim($_POST['category']);
    $contact_info = trim($_POST['contact_info']);
    $location = trim($_POST['location']);
    $address = trim($_POST['address']);

    // Handle image upload
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/items/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $target_file = $target_dir . basename($_FILES["image"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $valid_types = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($imageFileType, $valid_types) && move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_url = $target_file;
        } else {
            echo "Error uploading the image.";
            exit();
        }
    }

    // Insert the data into the items table
    $sql = "INSERT INTO items (user_id, item_name, description, image_url, price, category, status, owner_contact, location, address) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Statement preparation failed: " . $conn->error);
    }
    $stmt->bind_param("isssdsssss", $user_id, $item_name, $description, $image_url, $price, $category, $status, $contact_info, $location, $address);

    if ($stmt->execute()) {
        // Redirect or show success message
        header("Location: dashboard.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $target_dir = "uploads/profile_pictures/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $target_file = $target_dir . basename($_FILES["profile_picture"]["name"]);
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $valid_types = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($imageFileType, $valid_types) && move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $target_file)) {
        $sql_update_picture = "UPDATE users SET profile_picture = ? WHERE id = ?";
        execute_query($conn, $sql_update_picture, [$target_file, $user_id], "si");
        header("Location: dashboard.php");
        exit();
    } else {
        echo "Error uploading profile picture.";
        exit();
    }
}

// Fetch user data
$user_data = execute_query($conn, "SELECT * FROM users WHERE id = ?", [$user_id], "i")->fetch_assoc();
$result_requests = execute_query($conn, "SELECT * FROM requests WHERE user_id = ?", [$user_id], "i");
$result_donations = execute_query($conn, "SELECT * FROM items WHERE user_id = ?", [$user_id], "i");
$result_borrowed_items = execute_query($conn, "SELECT * FROM borrowed_items WHERE user_id = ?", [$user_id], "i");
$result_donated_items = execute_query($conn, "SELECT * FROM donated_items WHERE user_id = ?", [$user_id], "i");

// Handle logout
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: home.html");
    exit();
}

$conn->close();
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Helping Hands</title>
    <link rel="icon" type="image/x-icon" href="/assets/logo.png">
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" type="text/css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,100;0,300;0,400;0,700;0,900;1,100;1,300;1,400;1,700;1,900;1,100;1,300;1,400;1,700;1,900&family=Parkinsans:wght@300..800&display=swap" rel="stylesheet">  
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

    <!-- Lower Header Part -->
    <section class="py-5 px-12 flex justify-between text-gray-500 mb-0">
        <div class="w-20">
            <img src="/assets/logo.png" alt="">
        </div>
        <div style="padding-bottom: 50px;">
            <!-- Form to handle the logout -->
            <form method="post" action="">
                <button type="submit" name="logout" class="btn-main">Log Out</button>
            </form>
        </div>
    </section>

    <div class="flex">
        <!-- Sidebar -->
        <div class="w-64 bg-gray-800 text-white p-4">
            <h2 class="text-xl font-bold">Dashboard</h2>
            <ul class="mt-6 space-y-4">
                <li><a href="items.html" class="text-gray-300 hover:text-white">Browse Items</a></li>
                <li><a href="#my-requests" class="text-gray-300 hover:text-white">My Requests</a></li>
                <li><a href="#my-donations" class="text-gray-300 hover:text-white">My Donations</a></li>
                <li><a href="#borrowed-items" class="text-gray-300 hover:text-white">Borrowed Items</a></li>
                <li><a href="#donated-items" class="text-gray-300 hover:text-white">Donated Items</a></li>
                <li><a href="#settings" class="text-gray-300 hover:text-white">Settings</a></li>
                <!-- Profile Picture Upload Form under Settings -->
                <li id="upload-picture" class="mt-6">
                    <form action="dashboard.php" method="post" enctype="multipart/form-data">
                        <label for="profile_picture" class="block mb-2">Change Profile Picture</label>
                        <input type="file" name="profile_picture" id="profile_picture" class="block mb-4" accept="image/*">
                        <button type="submit" style="background-color: #508AA8;padding: 10px 20px; border: none; border-radius: 10px; color: white">Upload</button>
                    </form>
                </li>
            </ul>
        </div>
      
        <!-- Main Content Area -->
        <div class="flex-1 p-8 -mt-10">
            <div class="flex items-center justify-between gap-[100px] mb-5 mx-5">
                <h1 class="text-3xl font-semibold mb-4">Welcome, <?= htmlspecialchars($user_data['name']); ?>!</h1>
                <img src="<?= $user_data['profile_picture'] ? $user_data['profile_picture'] : 'default-profile.png'; ?>" alt="Profile Picture" class="w-24 h-24 rounded-full">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- My Requests Section -->
                <div id="my-requests" class="bg-white p-6 shadow-lg rounded-lg">
                    <h2 class="text-xl font-semibold mb-4">My Requests</h2>
                    <ul class="space-y-4">
                        <?php while ($row = $result_requests->fetch_assoc()): ?>
                            <li class="flex justify-between items-center">
                                <span><?= $row['item_name'] ?></span>
                                <span class="bg-yellow-200 text-yellow-700 px-3 py-1 rounded"><?= $row['status'] ?></span>
                            </li>
                        <?php endwhile; ?>
                        <li><button class="btn-main">Request New Item</button></li>
                    </ul>
                </div>
      
                <!-- My Donations Section -->
                <div id="my-donations" class="bg-white p-6 shadow-lg rounded-lg">
                    <h2 class="text-xl font-semibold mb-4">My Donations</h2>
                    <ul class="space-y-4">
                        <?php while ($row = $result_donations->fetch_assoc()): ?>
                            <li class="flex justify-between items-center">
                                <span><?= $row['item_name'] ?></span>
                                <span class="bg-blue-200 text-blue-700 px-3 py-1 rounded"><?= $row['status'] ?></span>
                            </li>
                        <?php endwhile; ?>
                        <li><button class="btn-main" onclick="showNewDonationForm()">Add New Donation</button></li>
                    </ul>
                </div>

                <div id="new-donation-form" class="hidden bg-white p-6 shadow-lg rounded-lg mt-6">
    <h2 class="text-xl font-semibold mb-4">Add New Donation</h2>
    <form action="dashboard.php" method="post" enctype="multipart/form-data">
        <label for="item_name" class="block mb-2">Item Name</label>
        <input type="text" id="item_name" name="item_name" class="w-full p-2 border border-gray-300 rounded mb-4" required>

        <label for="description" class="block mb-2">Description</label>
        <textarea id="description" name="description" class="w-full p-2 border border-gray-300 rounded mb-4" required></textarea>

        <label for="price" class="block mb-2">Price (Optional)</label>
        <input type="number" id="price" name="price" class="w-full p-2 border border-gray-300 rounded mb-4">

        <label for="status" class="block mb-2">Status</label>
        <select id="status" name="status" class="w-full p-2 border border-gray-300 rounded mb-4" required>
            <option value="Sale">Sale</option>
            <option value="Borrowing">Borrowing</option>
            <option value="Donation">Donation</option>
        </select>

        <!-- New fields for category, contact info, location, address -->
        <label for="category" class="block mb-2">Category</label>
        <input type="text" id="category" name="category" class="w-full p-2 border border-gray-300 rounded mb-4" required>

        <label for="contact_info" class="block mb-2">Contact Information</label>
        <input type="text" id="contact_info" name="contact_info" class="w-full p-2 border border-gray-300 rounded mb-4" required>

        <label for="location" class="block mb-2">Location</label>
        <input type="text" id="location" name="location" class="w-full p-2 border border-gray-300 rounded mb-4" required>

        <label for="address" class="block mb-2">Address</label>
        <textarea id="address" name="address" class="w-full p-2 border border-gray-300 rounded mb-4" required></textarea>

        <label for="image" class="block mb-2">Item Image (Optional)</label>
        <input type="file" id="image" name="image" class="w-full p-2 border border-gray-300 rounded mb-4">

        <button type="submit" name="add_donation" class="btn-main">Submit Donation</button>
    </form>
</div>
            </div>
          <!-- Borrowed and Donated Items -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            <!-- Borrowed Items -->
            <div id="borrowed-items" class="bg-white p-6 shadow-lg rounded-lg">
              <h2 class="text-xl font-semibold mb-4">Borrowed Items</h2>
              <ul class="space-y-4">
                <?php while ($row = $result_borrowed_items->fetch_assoc()): ?>
                    <li class="flex justify-between items-center">
                      <span><?= $row['item_name'] ?></span>
                      <span class="bg-green-200 text-green-700 px-3 py-1 rounded"><?= $row['status'] ?></span>
                    </li>
                <?php endwhile; ?>
              </ul>
            </div>

            
          </div>
        </div>
    </div>

    <footer class="bg-gray-100 text-black text-center p-20 mt-10 text-xl">
        <div class="container mx-auto">
          <p>&copy; 2024 Local Donation & Resource Sharing Platform. All rights reserved.</p>
          <div class="mt-2 space-x-4">
            <a href="#" class="hover:underline">Privacy Policy</a>
            <a href="#" class="hover:underline">Terms of Service</a>
            <a href="#" class="hover:underline">Contact Us</a>
          </div>
        </div>
      </footer>

    <script>
      function showNewDonationForm() {
        const form = document.getElementById('new-donation-form');
        form.classList.toggle('hidden');
    }

    </script>
</body>
</html>

