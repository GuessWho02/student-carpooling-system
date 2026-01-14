<?php
$_title = 'Driver Dashboard';
$_head  = '';
$_foot  = '';
include '../_backArrow.php';
include '../base.php';
include 'saveCurrentAddress.php';
include '../driverFooter.php';

function getUser($driverID, $db)
{
    $query = "SELECT * FROM driver WHERE driverID = :driverID";
    $stm = $db->prepare($query);
    $stm->bindParam(':driverID', $driverID, PDO::PARAM_STR);
    $stm->execute();
    return $stm->fetch(PDO::FETCH_ASSOC);
}

if (isset($_SESSION['driverID'])) {
    $driverID = $_SESSION['driverID'];
    $user = getUser($driverID, $db);
} else {
    echo '<script>
        alert("You must be logged in to access this page.");
        window.location.href = "driverLogin.php";
        </script>';
    exit;
}

try {
    // Create a PDO connection to the carpooling database
    $db = new PDO('mysql:host=localhost;dbname=fyp', 'root', '', [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    ]);

    // Set the PDO error mode to exception
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Retrieve all bookings in progress for the driver grouped by destination
    $bookingQuery = "
        SELECT b.bookingID, pr.passengerID, p.name, pr.pickupLocation, pr.destination, pr.numberOfPassengers, b.requestID, pr.requestStatus
        FROM bookings b
        JOIN PassengerRequest pr ON b.requestID = pr.requestID
        JOIN Passenger p ON pr.passengerID = p.passengerID
        WHERE b.driverID = :driverID AND b.bookingStatus = 'On Booking'
        ORDER BY pr.destination
    ";
    $bookingStmt = $db->prepare($bookingQuery);
    $bookingStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
    $bookingStmt->execute();
    $bookings = $bookingStmt->fetchAll();

    // Calculate total passengers
    $totalPassengers = 0;
    foreach ($bookings as $booking) {
        $totalPassengers += $booking->numberOfPassengers;
    }

} catch (PDOException $e) {
    // If an exception occurs, display an error message
    echo "Error: " . $e->getMessage();
}

function displayUserName($user)
{
    // Check if user information was retrieved
    if ($user) {
        // Display user name in a card
        echo '<div class="profile-container">';
        echo '<div class="profile-img">';
        if (!empty($user['profilePic'])) {
            // If the user has a profile picture, display it
            echo '<img src="data:image/jpeg;base64,' . base64_encode($user['profilePic']) . '" alt="Profile Picture">';
        } else {
            // If the user does not have a profile picture, use the default picture
            echo '<img src="https://e7.pngegg.com/pngimages/550/997/png-clipart-user-icon-foreigners-avatar-child-face.png" alt="Default Profile Picture">';
        }
        echo '</div>';
        echo '<div class="profile-description">';
        echo '<p class="user-title"><a href="driverProfile.php">' . $user['name'] . '</a></p>';
        echo '</div>';
        echo '</div>';
        echo '<div class="menu-bar">';
        echo '</div>';
        echo '</div>';
    } else {
        // Handle the case where no user information is found
        echo '<p>User not found.</p>';
    }
}


function displayProceedButton($bookings)
{
    if (!empty($bookings)) {
        $allChecked = true;
        foreach ($bookings as $booking) {
            if ($booking->requestStatus != 'Pick Up' && $booking->requestStatus != 'Paid') {
                $allChecked = false;
                break;
            }
        }
        
        if ($allChecked) {
            return '<button id="proceedButton" class="add-request-button" onclick="validateAndProceed()">Proceed</button>';
        }
    }
    // Return an empty string if no button is to be displayed
    return '';
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $_title ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom, #1080A7 30%, #D9D9D9 30%, #D9D9D9 100%);
            display: flex;
            /* Use flexbox for centering */
            justify-content: center;
            /* Center horizontally */
            align-items: center;
            /* Center vertically */
            min-height: 100vh;
            /* Ensure full viewport height */
        }

        .username-container {
            background-color: #3498db;
            width: 200px;
            /* Adjust the width as per your preference */
            display: flex;
            border-radius: 30px;
            /* Adjust the border-radius for a smaller container */
            padding: 10px;
            justify-content: space-between;
            margin-top: 20px;
            position: absolute;
            top: 0;
            right: 5px;
        }

        .profile-container {
            display: flex;
            gap: 0.5em;
            justify-content: space-between;
            align-items: center;
        }

        .profile-description {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .profile-img {
            border-radius: 50%;
            width: 70px;
            height: 70px;
            overflow: hidden;
        }

        .profile-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-title {
            color: white;
            font-weight: bold;
            font-size: 1.2em;
        }

        .container {
            background-color: #fff;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 85%;
            /* Adjusted to be more close to the sides */
            width: 600px;
            /* Adjusted container width */
            text-align: center;
        }

        section {
            margin-top: 0px;
        }

        .booking-container {
            margin-bottom: 20px;
        }

        .booking-card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Align content horizontally and vertically */
        }

        .booking-info {

            display: flex;
            flex-direction: column;
            /* Change to column layout */
            align-items: flex-start;
            /* Align items at the start of the container */
            justify-content: flex-start;
            /* Justify items at the start of the container */
            text-align: left;
        }


        .copy-icon {
            margin-left: 5px;
            cursor: pointer;
        }

        footer {
            background-color: #333;
            color: white;
            padding: 1em;
            text-align: center;
            position: fixed;
            bottom: 0;
            width: 100%;
        }

        .add-request-button {
            margin-top: 15px;
            background-color: #007BFF;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;

            transition: background-color 0.3s ease;
        }

        .add-request-button:hover {
            background-color: #0056b3;
        }

        .back-button {
            position: absolute;
            top: 10px;
            left: 10px;
            font-size: 20px;
            cursor: pointer;
        }

        .booking-checkbox {
            margin-left: center;
            /* Push the checkbox to the right */
            margin-top: 10px;
            /* Align the checkbox vertically to the center */
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 50;
            width: 100%;
            height: fixed;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);

        }

        .popup-content {
            background-color: #fefefe;
            margin: 90% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
        }


        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }

        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }

        /* Hide the default checkbox */
        .container input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }

        .containerCheckBox {
            display: block;
            position: relative;
            cursor: pointer;
            font-size: 1.5rem;
            user-select: none;
        }

        /* Create a custom checkbox */
        .checkmark {
            --clr: #0B6E4F;
            position: relative;
            top: 0;
            left: 0;
            height: 1.3em;
            width: 1.3em;
            background-color: #ccc;
            border-radius: 50%;
            transition: 300ms;
        }

        /* When the checkbox is checked, add a blue background */
        .container input:checked~.checkmark {
            background-color: var(--clr);
            border-radius: .5rem;
            animation: pulse 500ms ease-in-out;
        }

        /* Create the checkmark/indicator (hidden when not checked) */
        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
        }

        /* Show the checkmark when checked */
        .container input:checked~.checkmark:after {
            display: block;
        }

        /* Style the checkmark/indicator */
        .container .checkmark:after {
            left: 0.45em;
            top: 0.25em;
            width: 0.25em;
            height: 0.5em;
            border: solid #E0E0E2;
            border-width: 0 0.15em 0.15em 0;
            transform: rotate(45deg);
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 #0B6E4F90;
                rotate: 20deg;
            }

            50% {
                rotate: -20deg;
            }

            75% {
                box-shadow: 0 0 0 10px #0B6E4F60;
            }

            100% {
                box-shadow: 0 0 0 13px #0B6E4F30;
                rotate: 0;
            }
        }

        .label-text {
            margin-left: 5px;
            /* Add some spacing between the text and the checkbox */
            font-size: 16px;
            /* Adjust the font size */
            color: #333;
            /* Set the text color */
            /* Optionally, set the text to bold */
            /* Add any other styles you want for the label text */
        }
    </style>
</head>

<body>
<div class="username-container">
        <?php displayUserName($user); ?>
    </div>
    <div class="container">
        <section>
            <h3>Bookings In Progress</h3>

            <?php if (isset($bookings) && !empty($bookings)) : ?>
                <h4>Destination: <?= $booking->destination ?><span class="copy-icon" onclick="copyToClipboard('<?= $booking->destination ?>')">📋</span></h4>
                <?php foreach ($bookings as $booking) : ?>
                    <div class="booking-container">
                        <div class="booking-card">
                            <div class="booking-info">
                                <p style="font-size: 16px;">Passenger Name: <?= $booking->name ?></p>
                                <p style="font-size: 16px;">Pickup Location: <?= $booking->pickupLocation ?><span class="copy-icon" onclick="copyToClipboard('<?= $booking->pickupLocation ?>')">📋</span></p>
                            </div>
                            <?php
                            // Determine if the checkbox should be checked
                            $isChecked = ($booking->requestStatus == 'Pick Up' || $booking->requestStatus == 'Paid') ? 'checked disabled' : '';
                            ?>

                            <label class="containerCheckBox">
                                <input type="checkbox" id="<?= $booking->requestID ?>" class="booking-checkbox" <?= $isChecked ?>>
                                <div class="checkmark"></div>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>

                <p>Total passengers: <?= $totalPassengers ?></p>

                <!-- Display "Proceed" button if all checkboxes are checked -->
                <?php echo displayProceedButton($bookings); ?>

                <!-- Add More Requests button will be displayed if Proceed button is not displayed -->
                <?php if (!displayProceedButton($bookings)) : ?>
                    <button onclick="location.href='show Request.php'" class="add-request-button">Add More Requests</button>
                    <button onclick="location.href='route.php'" class="add-request-button">Route </button>
                    
                <?php endif; ?>

            <?php else : ?>
                <p>No bookings in progress.</p>
                <!-- Display the "Add More Requests" button -->
                <button onclick="location.href='show Request.php'" class="add-request-button">Add More Requests</button>
            <?php endif; ?>

            <!-- Non-displayed "Next Page" button -->
            <button id="nextPageButton" onclick="location.href='nextPage.php'" style="display: none;">Next Page</button>
           
         

        </section>
    </div>
    <div id="popupContainer" class="modal">
        <div class="popup-content">
            <span class="close" onclick="closePopup()">&times;</span>
            <p>You sure already Pick Up passenger ? </p>
            <a id="nextPageLink" class="add-request-button">Confirm</a>
        </div>
    </div>

    <script>
        function uncheckCheckboxAndClosePopup() {
            var popup = document.getElementById("popupContainer");
            var checkbox = popup.querySelector('.booking-checkbox');

            // Uncheck the checkbox
            checkbox.checked = false;

            // Hide the popup container
            popup.style.display = "none";
        }

        function copyToClipboard(text) {
            var tempInput = document.createElement('input');
            tempInput.value = text;
            document.body.appendChild(tempInput);
            tempInput.select();
            tempInput.setSelectionRange(0, 99999);
            document.execCommand('copy');
            document.body.removeChild(tempInput);
            alert('Copied to clipboard: ' + text);
        }

        function openPopup(requestID) {
            var popup = document.getElementById("popupContainer");
            var nextPageLink = document.getElementById("nextPageLink");
            nextPageLink.href = 'pickUp.php?requestID=' + requestID; // Set href dynamically
            popup.style.display = "block";
            var checkbox = document.getElementById(requestID);
            checkbox.removeAttribute('onchange'); // Remove onchange event handler
        }

        var checkboxes = document.querySelectorAll('.booking-checkbox');
        checkboxes.forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                var popup = document.getElementById("popupContainer");
                var nextPageLink = document.getElementById("nextPageLink");
                if (this.checked) {
                    nextPageLink.href = 'pickUp.php?requestID=' + this.id; // Set href dynamically
                    popup.style.display = "block"; // Show popup container
                } else {
                    popup.style.display = "none"; // Hide popup container if checkbox is unchecked
                }
            });
        });

        function closePopup() {
            var popup = document.getElementById("popupContainer");
            popup.style.display = "none";
            var checkbox = popup.querySelector('.booking-checkbox');

            // Uncheck the checkbox
            checkbox.checked = false;

        }

        // Call the togglePopup function when the page is loaded
        window.onload = closePopup();


        function validateAndProceed() {
            var checkboxes = document.querySelectorAll('.booking-checkbox');
            var allChecked = true;

            checkboxes.forEach(function(checkbox) {
                if (!checkbox.checked) {
                    allChecked = false;
                }
            });

            if (allChecked) {
                // Find the checked checkbox and get its ID
                var bookingID;
                checkboxes.forEach(function(checkbox) {
                    if (checkbox.checked) {
                        bookingID = checkbox.id;
                    }
                });
                // Construct the URL with the bookingID and redirect
                var url = 'showDestination.php?requestID=' + encodeURIComponent(bookingID);
                window.location.href = url;
            } else {
                alert('Please check all checkboxes before proceeding.');
            }
        }
    </script>
</body>

</html>