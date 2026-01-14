<?php
// include '../notification.php';
include '../base.php';
// include '../AutoRefresh.php';
include '../_backArrow.php';
// include '../footer.php';

// Retrieve user information
function getUser($passengerID, $db)
{
    $query = "SELECT * FROM passenger WHERE passengerID = :passengerID";
    $stm = $db->prepare($query);
    $stm->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
    $stm->execute();
    return $stm->fetch(PDO::FETCH_ASSOC);
}

if (isset($_SESSION['passengerID'])) {
    $passengerID = $_SESSION['passengerID'];
    $user = getUser($passengerID, $db);
} else {
    $user = null;
}

// GET data from database including transaction amount
$stmt = $db->prepare("
    SELECT pr.requestMakeTime AS date, pr.pickupLocation, pr.destination, pr.numberOfPassengers, pr.requestStatus, t.amount AS amount
    FROM passengerrequest AS pr
    LEFT JOIN bookings AS b ON pr.requestID = b.requestID
    LEFT JOIN transaction AS t ON b.bookingID = t.bookingID
    WHERE pr.passengerID = :passengerID AND t.type = 'Pay'
");
$stmt->bindParam(':passengerID', $_SESSION['passengerID'], PDO::PARAM_STR);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
/* General styling */
body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 0;
    background-color: #3498db;
}

.container {
    max-width: 800px;
    margin: 40px auto;
    padding: 20px;
    background-color: #fff;
    border-radius: 8px;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
}

.header {
    text-align: center;
    margin-bottom: 20px;
}

.header h2 {
    margin: 0;
}

/* Tab container styling */
.tab_container {
    display: flex;
    justify-content: space-around;
    margin-bottom: 20px;
}

/* Tab styling */
.tab {
    padding: 10px 20px;
    background-color: #f2f2f2; 
    color: #555; 
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.3s ease, color 0.3s ease;
}

.tab:hover {
    background-color: #e0e0e0; 
}

.tab.active {
    background-color: #3498db;
    color: #fff;
}

/* Content styling */
.tab_content {
    display: none;
    padding: 20px;
    border: 1px solid #ccc;
    border-top: none;
    border-radius: 0 0 8px 8px;
}

.tab_content.active {
    display: block;
}

/* Input styling */
.input_container {
    margin-bottom: 20px;
}

.input_container label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.input_container input[type="text"] {
    width: 100%; 
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
    outline: none;
    font-size: 16px;
    box-sizing: border-box;
}

/* Button styling */
.button_container {
    display: flex;
    justify-content: space-between;
    margin-top: 20px;
}

.button_container button {
    flex: 1; 
    margin-right: 10px; 
    padding: 12px;
    border: none;
    border-radius: 4px;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.button_container button:first-child {
    margin-right: 0; 
}

.button_container button[type="button"] {
    background-color: #3498db;
}

.button_container button[type="submit"] {
    background-color: #e74c3c;
}

.button_container button:hover {
    opacity: 0.9;
}

.amount {
    color: #e74c3c;
}

.profile_picture_container {
    margin-bottom: 20px;
    text-align: center;
}

.profile_picture_container img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #3498db;
}
table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        table th {
            background-color: #3498db;
            color: white;
        }
</style>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
</head>

<body>
<div class="container">
    <div class="header">
        <h2>User Profile</h2>
    </div>
    <div class="tab_container">
        <div class="tab active" onclick="toggleTab('profile')">Profile</div>
        <div class="tab" onclick="toggleTab('history')">History</div>
    </div>
    
    <div id="profile" class="tab_content active">
        <div class="profile_picture_container">
            <?php if (!empty($user['profilePic'])) : ?>
                <img src="data:image/jpeg;base64,<?= base64_encode($user['profilePic']); ?>">
            <?php else : ?>
                <img src="https://e7.pngegg.com/pngimages/550/997/png-clipart-user-icon-foreigners-avatar-child-face.png" alt="Default Profile Picture" style="max-width: 200px;">
            <?php endif; ?>
        </div>
        <div class="input_container">
            <label>Student ID:</label>
            <input type="text" value="<?= $user['studentID']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Name:</label>
            <input type="text" value="<?= $user['name']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Gender:</label>
            <input type="text" value="<?= $user['gender']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Phone:</label>
            <input type="text" value="<?= $user['phone']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Email:</label>
            <input type="text" value="<?= $user['email']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Address:</label>
            <input type="text" value="<?= $user['address']; ?>" readonly>
        </div>
        <div class="button_container">
            <form id="deleteForm" method="post" action="passengerDelete.php">
                <input type="hidden" name="passengerID" value="<?= $_SESSION['passengerID']; ?>">
                <button type="button" onclick="window.location.href='passengerEdit.php?passengerID=<?= $_SESSION['passengerID']; ?>'">Edit User</button>
                <button type="submit" onclick="return confirmDelete()">Delete Account</button>
            </form>
        </div>
    </div>
    <div id="history" class="tab_content">
        <?php if (empty($history)) : ?>
            <p style="margin-top: 40px;">No history found.</p>
        <?php else : ?>
            <table>
                <tr>
                    <th>Complete Time</th>
                    <th>Pickup Location</th>
                    <th>Destination</th>
                    <th>Number of Passengers</th>
                    <th>Request Status</th>
                    <th>Amount</th>                    
                </tr>
                    
                <?php foreach ($history as $row) : ?>
                    <tr>
                        <td><?= $row['date'] ?></td>
                        <td><?= $row['pickupLocation'] ?></td>
                        <td><?= $row['destination'] ?></td>
                        <td><?= $row['numberOfPassengers'] ?></td>
                        <td><?= $row['requestStatus'] ?></td>
                        <td class="amount">-RM <?php echo $row['amount']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
    <script>
        function toggleTab(tabName) {
            // Hide all tab contents
            var tabContents = document.querySelectorAll('.tab_content');
            tabContents.forEach(function(tabContent) {
                tabContent.classList.remove('active');
            });

            // Deactivate all tabs
            var tabs = document.querySelectorAll('.tab');
            tabs.forEach(function(tab) {
                tab.classList.remove('active');
            });

            // Activate the selected tab and corresponding tab content
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
        }

        function confirmDelete() {
            var result = confirm("Are you sure you want to delete your account?");
            if (result) {
                window.location.href = 'passengerDelete.php';
                return true;
            } else {
                window.location.href = 'passengerProfile.php';
                return false;
            }
        }
    </script>
    </div>
</body>