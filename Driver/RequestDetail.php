<?php
$_title = 'Selected Passenger and Request Details';
$_head  = '';
$_foot  = '';
$error_message = '';
include '../_backArrow.php';
include '../alertFunction.php';
include '../base.php';

// Check if requestID is set in the URL parameters
if (isset($_GET['requestId'])) {
    $requestId = $_GET['requestId'];
    // echo "Request ID: $requestId"; // Debug statement to ensure requestID is received
} else {
    $error_message = "Error: Request ID not provided.";
}

if (isset($_SESSION['current_address'])) {
    // Retrieve the address from the session variable
    $currentAddress = $_SESSION['current_address'];
} else {
}


try {
    // Create a PDO connection to the carpooling database
    $db = new PDO('mysql:host=localhost;dbname=fyp', 'root', '', [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    ]);

    // Set the PDO error mode to exception
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Retrieve selected passenger details based on the passed requestID parameter
    $passengerRequestQuery = "
        SELECT pr.*, p.*
        FROM PassengerRequest pr
        JOIN Passenger p ON pr.passengerID = p.passengerID
        WHERE pr.requestID = :requestId
    ";
    $passengerRequestStmt = $db->prepare($passengerRequestQuery);
    $passengerRequestStmt->bindParam(':requestId', $requestId, PDO::PARAM_STR);
    $passengerRequestStmt->execute();
    $passengerRequest = $passengerRequestStmt->fetch();

    if (!$passengerRequest) {
        // Alert if passenger request not found
        echo '<script>alert("Error: Passenger request not found.");</script>';
    }

    // Retrieve corresponding passenger details
    $passengerId = $passengerRequest->passengerID;

    $passengerQuery = "
        SELECT *
        FROM Passenger
        WHERE passengerID = :passengerId
    ";
    $passengerStmt = $db->prepare($passengerQuery);
    $passengerStmt->bindParam(':passengerId', $passengerId, PDO::PARAM_STR);
    $passengerStmt->execute();
    $selectedPassenger = $passengerStmt->fetch();

    $driverID = isset($_SESSION['driverID']) ? $_SESSION['driverID'] : '';

    // Handle the button click to store data to Bookings table
    if (isset($_POST['confirmBooking'])) {
        // Check if the driver has any existing bookings
        $existingBookingsQuery = "
        SELECT COUNT(*) as totalBookings
        FROM bookings
        WHERE driverID = :driverID AND bookingStatus = 'On Booking'
        ";

        $existingBookingsStmt = $db->prepare($existingBookingsQuery);
        $existingBookingsStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
        $existingBookingsStmt->execute();
        $totalBookings = $existingBookingsStmt->fetch(PDO::FETCH_ASSOC)['totalBookings'];

        if ($totalBookings == 0) {
            // If the driver has no existing bookings, directly proceed with the booking confirmation
            showAlert("here1");
            confirmBooking($db, $driverID, $passengerRequest);
        } else {
            // If the driver has existing bookings, validate if the destination matches any existing bookings           
            $existingBookingsQuery = "
                SELECT pr.destination, pr.requestedDate, pr.requestTime
                FROM PassengerRequest pr
                JOIN Bookings b ON pr.requestID = b.requestID
                WHERE b.driverID = :driverID AND b.bookingStatus = 'On Booking'
            ";

            $checkDestinationsStmt = $db->prepare($existingBookingsQuery);
            $checkDestinationsStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
            $checkDestinationsStmt->execute();
            $existingBookings = $checkDestinationsStmt->fetchAll(PDO::FETCH_ASSOC);

            // Check if the destination of the new request matches any existing destinations
            if (in_array($passengerRequest->destination, array_column($existingBookings, 'destination'))) {
                // If the destination matches, proceed with additional validation

                // Check if the total number of passengers exceeds the capacity limit (4)
                $totalPassengers = getTotalPassengers($db, $driverID);
                $newPassengers = $passengerRequest->numberOfPassengers;
                if (($totalPassengers + $newPassengers) > 4) {
                    // Alert if total passengers exceed capacity limit
                    showAlert("The total number of passengers for the driver's current bookings exceeds the capacity limit");
                } else {
                    // Validate date and time

                    foreach ($existingBookings as $booking) {
                        // Check if the date and time of the new request conflict with any existing bookings
                        if ($passengerRequest->requestedDate == $booking['requestedDate']) {
                            if ($passengerRequest->requestTime ==  $booking['requestTime']) {
                                confirmBooking($db, $driverID, $passengerRequest);
                            } else {
                                // Alert if there is a date and time conflict with existing bookings
                                showAlert("The requested time must same with existing booking.");
                            }
                        } else {
                            showAlert("The requested date must same as existing booking");
                        }
                    }
                }
            } else {
                // Alert if destination does not match any existing bookings
                showAlert("The destination does not match any existing bookings.");
            }
        }
    }
} catch (PDOException $e) {
    // If an exception occurs, display an error message
    $error_message = "Error: " . $e->getMessage();
    showAlert($error_message);
}


function confirmBooking($db, $driverID, $passengerRequest)
{
    // Generate the next bookingID based on the count of booking rows in the database
    $stmt = $db->query("SELECT COUNT(*) as count FROM Bookings");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'] + 1;
    $bookingID = 'B' . str_pad($count, 3, '0', STR_PAD_LEFT);



    // Get the current time in Kuala Lumpur
    $bookingTime = date_create('now', new DateTimeZone('Asia/Kuala_Lumpur'))->format('Y-m-d H:i:s');

    // Insert the booking details into the Bookings table
    $query = "
        INSERT INTO Bookings (bookingID, driverID, requestID, bookingTime, bookingStatus, driverCurrentAddress)
        VALUES (:bookingID, :driverID, :requestID, :bookingTime, 'On Booking', :driverCurrentAddress)
    ";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':bookingID', $bookingID);
    $stmt->bindParam(':driverID', $driverID);
    $stmt->bindParam(':requestID', $passengerRequest->requestID);
    $stmt->bindParam(':bookingTime', $bookingTime);
    $stmt->bindParam(':driverCurrentAddress', $_SESSION['current_address']);
    $stmt->execute();

    // Update requestStatus to 'On Booking' in PassengerRequest table
    $updateRequestStatusQuery = "
        UPDATE PassengerRequest
        SET requestStatus = 'Accepted'
        WHERE requestID = :requestID
    ";

    $updateRequestStatusStmt = $db->prepare($updateRequestStatusQuery);
    $updateRequestStatusStmt->bindParam(':requestID', $passengerRequest->requestID, PDO::PARAM_STR);
    $updateRequestStatusStmt->execute();

    // Redirect to a success page or perform other actions
    // Assuming $bookingID is the variable containing the bookingID
    header("Location: booking_success.php?bookingID=$bookingID");
    exit();
}

function getTotalPassengers($db, $driverID)
{
    // Check the total number of passengers for the driver's current bookings
    $totalPassengersQuery = "
        SELECT SUM(pr.numberOfPassengers) as totalPassengers
        FROM Bookings b
        JOIN PassengerRequest pr ON b.requestID = pr.requestID
        WHERE b.driverID = :driverID AND b.bookingStatus = 'On Booking'
    ";

    $totalPassengersStmt = $db->prepare($totalPassengersQuery);
    $totalPassengersStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
    $totalPassengersStmt->execute();
    $totalPassengers = (int) $totalPassengersStmt->fetch(PDO::FETCH_ASSOC)['totalPassengers'];

    return $totalPassengers;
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
            overflow: hidden;
            /* Hide scrollbar */
            background-attachment: fixed;
            /* Fix the background */

            height: 100%;
            overflow-y: auto;
        }

        h2 {
            color: black;
            padding: 1em 1em;
            text-align: center;
        }

        h3 {
            color: black;
            padding: 0.7em 0.7em;
            text-align: center;
        }

        section {
            margin: 20px;
        }

        .passenger-details {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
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

        .booking-button {
            margin-top: 15px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            border-radius: 5px;
        }

        /* Close button */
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

        .proceed-button {
            margin-top: 5px;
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

        .proceed-button-container {
            text-align: center;
        }
    </style>
</head>

<body>

    <div class="back-button" onclick="goBack()">
        &#9664; Back
    </div>
    <section>
        <h2>Selected Passenger and Request Details</h2>

        <?php if (isset($selectedPassenger) && isset($passengerRequest)) : ?>
            <div class="passenger-details">
                <h3>Passenger Details</h3>
                <p><strong>Name:</strong> <?= $selectedPassenger->name ?></p>
                <p><strong>Phone:</strong> <?= $selectedPassenger->phone ?></p>
                <!-- Add more details as needed -->

                <h3>Request Details</h3>
                <p><strong>Requested Date:</strong> <?= $passengerRequest->requestedDate ?></p>
                <p><strong>Requested Time:</strong> <?= $passengerRequest->requestTime ?></p>
                <p><strong>Pickup Location:</strong> <?= $passengerRequest->pickupLocation ?></p>
                <p><strong>Destination:</strong> <?= $passengerRequest->destination ?></p>
                <p><strong>Number of Passengers:</strong> <?= $passengerRequest->numberOfPassengers ?></p>

                <!-- Add more details as needed -->

                <!-- Button to confirm the booking with onclick attribute to display error message -->
                <div class="proceed-button-container">
                    <form method="post" action="">
                        <button type="submit" name="confirmBooking" class="proceed-button">Confirm Booking</button>
                    </form>

                </div>
            </div>
        <?php else : ?>
            <p>No details available.</p>
        <?php endif; ?>

        <!-- The Modal -->
        <div id="errorModal" class="modal">
            <!-- Modal content -->
            <div class="modal-content">
                <span class="close">&times;</span>
                <p id="errorText"></p>
            </div>
        </div>

    </section>

    <!-- Script for modal functionality -->
    <script>
        // Get the modal
        var modal = document.getElementById('errorModal');

        // Get the <span> element that closes the modal
        var span = document.getElementsByClassName("close")[0];

        // When the user clicks the button, open the modal
        <?php if (!empty($error_message)) : ?>
            modal.style.display = "block";
            document.getElementById("errorText").innerText = "<?= $error_message ?>";
        <?php endif; ?>

        // When the user clicks on <span> (x), close the modal
        span.onclick = function() {
            modal.style.display = "none";
        }

        // When the user clicks anywhere outside of the modal, close it
        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>

</body>

</html>