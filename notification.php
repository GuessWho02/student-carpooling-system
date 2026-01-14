<?php

$passengerID = isset($_SESSION['passengerID']) ? $_SESSION['passengerID'] : '';

// Function to check for notifications
function checkNotifications($passengerID) {
    global $db;
    
    // Check for notifications for the specific passenger
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM passengerrequest WHERE passengerID = :passengerID AND requestStatus = 'Accepted'");
    $stmt->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Return 1 if there are pending notifications for the specific passenger, 0 otherwise
    return ($row['count'] > 0) ? '1' : '0';
}

// Check for notifications
$notification = checkNotifications($passengerID);

// Get driver's name, average rating, and profile picture if there is a notification
$driverInfo = '';
if ($notification === '1') {
    // Find the request ID associated with the passenger's current request
    $requestQuery = $db->prepare("
        SELECT requestID
        FROM passengerrequest
        WHERE passengerID = :passengerID AND requestStatus = 'Accepted'
    ");
    $requestQuery->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
    $requestQuery->execute();
    $requestRow = $requestQuery->fetch(PDO::FETCH_ASSOC);

    if ($requestRow) {
        $requestID = $requestRow['requestID'];

        // Find the booking associated with the request ID
        $bookingQuery = $db->prepare("
            SELECT driverID
            FROM bookings
            WHERE requestID = :requestID AND bookingStatus = 'On Booking'
        ");
        $bookingQuery->bindParam(':requestID', $requestID, PDO::PARAM_STR);
        $bookingQuery->execute();
        $bookingRow = $bookingQuery->fetch(PDO::FETCH_ASSOC);

        if ($bookingRow) {
            $driverID = $bookingRow['driverID'];

            // Find the driver's name, average rating, and profile picture
            $driverQuery = $db->prepare("
                SELECT d.name, d.profilePic, AVG(dr.rating) AS avg_rating
                FROM driver d
                LEFT JOIN driverrating dr ON d.driverID = dr.driverID
                WHERE d.driverID = :driverID
                GROUP BY d.driverID, d.profilePic, d.name
            ");
            $driverQuery->bindParam(':driverID', $driverID, PDO::PARAM_STR);
            $driverQuery->execute();
            $driverRow = $driverQuery->fetch(PDO::FETCH_ASSOC);

            if ($driverRow) {
                $driverName = $driverRow['name'];
                $driverPic = $driverRow['profilePic'];
                $averageRating = round($driverRow['avg_rating'], 1);
                $driverInfo = [
                    'name' => $driverName,
                    'profilePic' => $driverPic,
                    'averageRating' => $averageRating
                ];
            }
        }
    }
}

// Check for notifications only if they haven't been shown before
if (!isset($_SESSION['notification_shown']) || $_SESSION['notification_shown'] !== true) {
    $notification = checkNotifications($passengerID);
    
    if ($notification) {
        $_SESSION['notification_shown'] = true;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Passenger Page</title>
<style>
/* Popup styles */
.popup-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Semi-transparent background */
    z-index: 999; /* Ensure it appears on top of other elements */
    display: none; /* Hide by default */
    justify-content: center;
    align-items: center;
}

.popup-content {
    background-color: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
    max-width: 400px;
    text-align: center;
    animation: slideIn 0.5s forwards; /* Animation to slide in */
}

/* Animation keyframes */
@keyframes slideIn {
    from { opacity: 0; transform: translateY(-50px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>

<!-- Popup markup -->
<div class="popup-overlay" id="popup" onclick="hidePopup()">
    <div class="popup-content">
        <h2>Notification</h2>
        <p>Your request has been accepted!</p>
            <?php if (!empty($driverInfo['profilePic'])) : ?>
                <p><img src="data:image/jpeg;base64,<?= base64_encode($driverInfo['profilePic']); ?>" alt="Driver Profile Picture" style="width: 100px; height: 100px; border-radius: 50%;"></p>
                <p>Driver: <?= htmlspecialchars($driverInfo['name']); ?> | Average Rating: <?= htmlspecialchars($driverInfo['averageRating']); ?></p>
            <?php else : ?>
                <p>Driver: <?= htmlspecialchars($driverInfo['name']); ?> | Average Rating: <?= htmlspecialchars($driverInfo['averageRating']); ?></p>
            <?php endif; ?>
            
        
    </div>
</div>

<script>
// Function to show the popup
function showPopup() {
    var popup = document.getElementById("popup");
    popup.style.display = "flex"; // Display the popup
}

// Function to hide the popup
function hidePopup() {
    var popup = document.getElementById("popup");
    popup.style.display = "none"; // Hide the popup
}
</script>

<?php
if ($notification === '1') {
    echo '<script>showPopup();</script>'; // Show the popup if there is a notification
}
?>

</body>
</html>

<?php
    }
}
?>
