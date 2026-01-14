<?php
include '../base.php';
include '../_backArrow.php';
require_once('../tcpdf/tcpdf.php');

// Function to get driver data from the database
function getUser($driverID, $db) {
    $query = "SELECT * FROM driver WHERE driverID = :driverID";
    $stm = $db->prepare($query);
    $stm->bindParam(':driverID', $driverID, PDO::PARAM_STR);
    $stm->execute();
    return $stm->fetch(PDO::FETCH_ASSOC);
}

// Function to get car data from the database
function getCar($driverID, $db) {
    $query = "SELECT * FROM car WHERE driverID = :driverID";
    $stm = $db->prepare($query);
    $stm->bindParam(':driverID', $driverID, PDO::PARAM_STR);
    $stm->execute();
    return $stm->fetch(PDO::FETCH_ASSOC);
}

// Function to get the average rating from the database
function getAverageRating($db, $driverID) {
    // Prepare the query to get the average rating for the specified driverID
    $query = "SELECT AVG(rating) AS average_rating FROM driverrating WHERE driverID = :driverID";
    $stm = $db->prepare($query);
    $stm->bindParam(':driverID', $driverID, PDO::PARAM_STR);
    $stm->execute();
    $result = $stm->fetch(PDO::FETCH_ASSOC);
    
    // Return the rounded average rating
    return round($result['average_rating'], 1);
}

if (isset($_SESSION['driverID'])) {
    $driverID = $_SESSION['driverID'];
    $user = getUser($driverID, $db); // Get driver data
    $car = getCar($driverID, $db); // Get car data
    $averageRating = getAverageRating($db, $driverID); // Get average rating
} else {
    $user = null;
    $car = null;
    $averageRating = 0;
}

// Get history data from the database
$stmt = $db->prepare("
    SELECT b.bookingTime, pr.requestedDate, pr.requestTime, pr.pickupLocation, pr.destination, pr.numberOfPassengers, pr.distance, pr.fare AS amount
    FROM bookings b
    LEFT JOIN passengerrequest pr ON b.requestID = pr.requestID
    WHERE b.driverID = :driverID AND b.bookingStatus = 'Completed'
");

$stmt->bindParam(':driverID', $_SESSION['driverID'], PDO::PARAM_STR);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total amount
$totalAmount = 0;
foreach ($history as $row) {
    $totalAmount += $row['amount'];
}

// Function to generate PDF
ob_start();

function generatePDF($history, $totalAmount) {
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Your Name');
    $pdf->SetTitle('Driver Earning Report');
    $pdf->SetSubject('Earnings Report');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    $pdf->AddPage();

    $html = '<h1>Driver Earning Report</h1>';
    $html .= '<table border="1">';
    $html .= '<tr><th>Request Date</th><th>Request Time</th><th>Pick up Location</th><th>Destination</th><th>Number of Passenger</th><th>Distance</th><th>Booking Time</th><th>Amount</th></tr>';
    foreach ($history as $row) {
        $html .= '<tr>';
        $html .= '<td>' . $row['requestedDate'] . '</td>';
        $html .= '<td>' . $row['requestTime'] . '</td>';
        $html .= '<td>' . $row['pickupLocation'] . '</td>';
        $html .= '<td>' . $row['destination'] . '</td>';
        $html .= '<td>' . $row['numberOfPassengers'] . '</td>';
        $html .= '<td>' . $row['distance'] . '</td>';
        $html .= '<td>' . $row['bookingTime'] . '</td>';
        $html .= '<td>+RM ' . number_format($row['amount'], 2) . '</td>';
        $html .= '</tr>';
    }
    $html .= '<tr><td colspan="7">Total Earn</td><td>+RM ' . number_format($totalAmount, 2) . '</td></tr>';
    $html .= '</table>';

    $pdf->writeHTML($html, true, false, true, false, '');

    $pdf->Output('driver_earnings_report.pdf', 'D');

    exit;

    ob_end_flush();
}

// Check if the PDF generation button is clicked
if (isset($_POST['generate_pdf'])) {
    generatePDF($history, $totalAmount);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Profile</title>
    <style>
        /* General Styling */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #3498db;
        }

        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .header h2 {
            margin: 0;
        }

        .tab_container {
            display: flex;
            justify-content: space-around;
            margin-bottom: 20px;
        }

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

        .input_container {
            margin-bottom: 20px;
        }

        .input_container label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .input_container input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            box-sizing: border-box;
        }

        .button_container {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            margin-top: 20px;
        }

        .button_container button {
            width: 100%;
            max-width: 200px;
            padding: 12px;
            margin: 5px 0;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            color: #fff;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .button_container button[type="button"] {
            background-color: #3498db;
        }

        .button_container button[type="button"]:hover {
            background-color: #2980b9;
        }

        .button_container .delete_button {
            background-color: #e74c3c;
        }

        .button_container .delete_button:hover {
            background-color: #c0392b;
        }

        .button_container .generate_report_button {
            background-color: #3498db;
        }

        .button_container .generate_report_button:hover {
            background-color: #2980b9;
        }

        .amount {
            color: #27ae60;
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
</head>

<body>
<div class="container">
    <div class="header">
        <h2>Driver Profile</h2>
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
            <label>Average Rating:</label>
            <input type="text" value="<?= $averageRating; ?>" readonly>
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
            <input type="hidden" name="driverID" value="<?php echo $_SESSION['driverID']; ?>">
            <button type="button" onclick="window.location.href='driverEdit.php?driverID=<?php echo $_SESSION['driverID']; ?>'">Edit User</button>
        </div>
        <label><h2>Car Information:</h2></label>
        <div class="input_container">
            <label>Car Type:</label>
            <input type="text" value="<?= $car['carType']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Car Plate:</label>
            <input type="text" value="<?= $car['carPlate']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Car Color:</label>
            <input type="text" value="<?= $car['carColor']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>Car Brand:</label>
            <input type="text" value="<?= $car['carBrand']; ?>" readonly>
        </div>
        <div class="input_container">
            <label>License:</label>
            <div class="image_container">
                <img src="data:image/jpeg;base64,<?= base64_encode($car['license']); ?>" style="max-width: 400px;">
            </div>
        </div>
        <div class="input_container">
            <label>Car Grant:</label>
            <div class="image_container">
                <img src="data:image/jpeg;base64,<?= base64_encode($car['carGrant']); ?>" style="max-width: 400px;">
            </div>
        </div>
        <div class="button_container">
            <form id="deleteForm" method="post" action="driverDelete.php">
                <input type="hidden" name="driverID" value="<?= $_SESSION['driverID']; ?>">
                <button type="button" onclick="window.location.href='carEdit.php?driverID=<?php echo $_SESSION['driverID']; ?>'">Edit Car</button><br>
                <button type="submit" class="delete_button" onclick="return confirmDelete()">Delete Account</button>
            </form>
        </div>
    </div>
    <div id="history" class="tab_content">
        <?php if (empty($history)) : ?>
        <p style="margin-top: 40px;">No history found.</p>
        <?php else : ?>
            <table>
                <tr>
                    <th>Booking Requested Date</th>
                    <th>Booking Requested Time</th>
                    <th>Pick up Location</th>
                    <th>Destination</th>
                    <th>Number of Passenger</th>
                    <th>Distance</th>
                    <th>Booking Complete Time</th>
                    <th>Amount</th>
                </tr>
                
                <?php foreach ($history as $row) : ?> 
                    <tr>
                        <td><?= $row['requestedDate']; ?></td>
                        <td><?= $row['requestTime']; ?></td>
                        <td><?= $row['pickupLocation']; ?></td>
                        <td><?= $row['destination']; ?></td>
                        <td><?= $row['numberOfPassengers']; ?></td>
                        <td><?= $row['distance']; ?></td>
                        <td><?= $row['bookingTime']; ?></td>
                        <td class="amount">+RM <?= number_format($row['amount'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total">
                    <td colspan="7">Total Earning</td>
                    <td class="amount">+RM <?= number_format($totalAmount, 2); ?></td>
                </tr>
            </table>
            <div class="button_container">
                <form method="post">
                    <button type="submit" name="generate_pdf" class="generate_report_button">Generate Earning Report</button>                
                </form>
            </div>
        <?php endif; ?>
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
                window.location.href = 'driverDelete.php';
                return true;
            } else {
                window.location.href = 'driverProfile.php';
                return false;
            }
        }
    </script>
</body>

</html>

