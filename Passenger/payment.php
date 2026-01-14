<?php
$_title = 'Driver Dashboard';
$_head  = '';
$_foot  = '';
include '../_backArrow.php';
include '../base.php';

// Retrieve the requestID from the URL parameter
$requestID = $_GET['requestID'];


try {
    // Fetch the driverID and bookingID using the requestID
    $requestQuery = "SELECT driverID, bookingID FROM bookings WHERE requestID = :requestID";
    $requestStmt = $db->prepare($requestQuery);
    $requestStmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
    $requestStmt->execute();
    $requestResult = $requestStmt->fetch(PDO::FETCH_ASSOC);


    $requestQuery = "
    SELECT pr.passengerID, p.name AS passengerName, pr.pickupLocation, pr.destination, pr.numberOfPassengers, pr.requestStatus, pr.fare
    FROM PassengerRequest pr
    JOIN Passenger p ON pr.passengerID = p.passengerID
    WHERE pr.requestID = :requestID
";
    $requestStmt = $db->prepare($requestQuery);
    $requestStmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
    $requestStmt->execute();
    $requestDetails = $requestStmt->fetch(PDO::FETCH_ASSOC);



    if ($requestResult) {
        $driverID = $requestResult['driverID'];
        $bookingID = $requestResult['bookingID'];
        $fare = $requestDetails['fare'];
        $numberOfPassengers = $requestDetails['numberOfPassengers'];


        $query = "SELECT requestID FROM bookings WHERE bookingID = :bookingID";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':bookingID', $bookingID, PDO::PARAM_STR);
        $stmt->execute();
        $bookingResult = $stmt->fetch(PDO::FETCH_ASSOC);

        // If the booking is found, retrieve the number of passengers from passengerRequest table
        if ($bookingResult) {
            $requestID = $bookingResult['requestID'];

            // Query to fetch the number of passengers from the passengerRequest table using the requestID
            $query = "SELECT numberOfPassengers FROM passengerRequest WHERE requestID = :requestID";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            // Return the number of passengers
            $NOP = $result['numberOfPassengers'];
        } else {
            // Booking not found
            return false;
        }
        // Retrieve all bookings in progress for the driver grouped by destination
        $bookingQuery = "
            SELECT b.bookingID, pr.passengerID, p.name AS passengerName, pr.pickupLocation, pr.destination, pr.numberOfPassengers, pr.requestStatus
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

        $totalPassengersTrip = 0;
        foreach ($bookings as $booking) {
            $totalPassengersTrip += $booking->numberOfPassengers;
        }

        // Calculate individual fare
        // Fare rate per passenger
    } else {
        echo "Request details not found for the provided request ID.";
        exit(); // Stop further execution if request details are not found
    }
} catch (PDOException $e) {
    // If an exception occurs, display an error message
    echo "Error: " . $e->getMessage();
    exit(); // Stop further execution in case of error
}
// Function to get the number of passengers from the booking table based on the booking ID

// Function to check the balance of passenger's e-wallet
function checkPassengerEWalletBalance($passengerID, $amount) {
    global $db;
    try {
        $query = "SELECT balance FROM ewallet WHERE passengerID = :passengerID";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result && $result['balance'] >= $amount;
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
        return false;
    }
}

// Function to deduct money from passenger's e-wallet
function deductFromPassengerEWallet($passengerID, $amount)
{
    global $db;
    try {
        // Deduct the specified amount from the passenger's e-wallet balance
        $query = "UPDATE ewallet SET balance = balance - :amount WHERE passengerID = :passengerID";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':amount', $amount, PDO::PARAM_STR);
        $stmt->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
        $stmt->execute();
        return true; // Deduction successful
    } catch (PDOException $e) {
        // Log or echo the error message for debugging
        echo "Deduction failed: " . $e->getMessage();
        return false; // Deduction failed
    }
}

// Function to transfer money to driver's e-wallet
function transferToDriverEWallet($driverID, $amount)
{
    global $db;
    try {
        // Add the specified amount to the driver's e-wallet balance
        $query = "UPDATE ewallet SET balance = balance + :amount WHERE driverID = :driverID";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':amount', $amount, PDO::PARAM_STR);
        $stmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
        $stmt->execute();
        return true; // Transfer successful
    } catch (PDOException $e) {
        // Log or echo the error message for debugging
        echo "Transfer failed: " . $e->getMessage();
        return false; // Transfer failed
    }
}

// Function to update passenger request status after payment
function updatePassengerRequestStatus($requestID, $status)
{
    global $db;
    try {
        // Update the request status in the PassengerRequest table
        $query = "UPDATE PassengerRequest SET requestStatus = :status WHERE requestID = :requestID";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
        $stmt->execute();
        return true; // Update successful
    } catch (PDOException $e) {
        // Log or echo the error message for debugging
        echo "Update failed: " . $e->getMessage();
        return false; // Update failed
    }
}

// Function to add a new transaction record
function addTransaction($passengerID, $driverID, $bookingID, $amount, $type)
{
    global $db;
    try {
        // Generate the transactionID
        $transactionID = generateTransactionID($db);

        // Prepare the SQL statement to insert a new transaction record
        $query = "INSERT INTO transaction (transactionID, passengerID, driverID, bookingID, amount, date, type) 
                  VALUES (:transactionID, :passengerID, :driverID, :bookingID, :amount, NOW(), :type)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':transactionID', $transactionID, PDO::PARAM_STR);
        $stmt->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
        $stmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
        $stmt->bindParam(':bookingID', $bookingID, PDO::PARAM_STR);
        $stmt->bindParam(':amount', $amount, PDO::PARAM_STR);
        $stmt->bindParam(':type', $type, PDO::PARAM_STR);
        $stmt->execute();
        return true; // Transaction record added successfully
    } catch (PDOException $e) {
        // Log or echo the error message for debugging
        echo "Error adding transaction: " . $e->getMessage();
        return false; // Transaction record addition failed
    }
}

function generateTransactionID($db)
{
    try {
        // Fetch the current maximum transactionID from the database
        $query = "SELECT MAX(transactionID) AS maxID FROM transaction";
        $stmt = $db->query($query);
        $maxID = $stmt->fetchColumn();

        // Extract the numeric part of the transactionID and increment it
        $numericPart = intval(substr($maxID, 1)) + 1;

        // Generate the new transactionID with leading zeroes
        $transactionID = 'T' . str_pad($numericPart, 3, '0', STR_PAD_LEFT);

        return $transactionID;
    } catch (PDOException $e) {
        // Log or echo the error message for debugging
        echo "Error generating transactionID: " . $e->getMessage();
        return false;
    }
}
// Function to calculate price for each booking based on the number of passengers



// Process payment if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['payButton'])) {
    if (isset($_POST['ewallet'])) {
        if (checkPassengerEWalletBalance($requestDetails['passengerID'], $fare)) {
            if (deductFromPassengerEWallet($requestDetails['passengerID'], $fare)) {
                if (transferToDriverEWallet($driverID, $fare)) {
                    if (updatePassengerRequestStatus($requestID, 'Paid')) {
                        if (addTransaction($requestDetails['passengerID'], $driverID, $bookingID, $fare, 'Pay') &&
                            addTransaction($requestDetails['passengerID'], $driverID, $bookingID, $fare, 'Receive')) {
                            header('Location: ../animate/paymentDone.php');
                            exit();
                        } else {
                            echo '<script>alert("Payment failed! Unable to add transaction record.");</script>';
                        }
                    } else {
                        echo '<script>alert("Payment failed! Unable to update request status.");</script>';
                    }
                } else {
                    echo '<script>alert("Payment failed! Unable to transfer payment to driver.");</script>';
                }
            } else {
                echo '<script>alert("Payment failed! Unable to deduct fare from your e-wallet.");</script>';
            }
        } else {
            echo '<script>alert("Insufficient balance in e-wallet."); window.location.href = "trackStatus.php";</script>';
        }
    } else {
        echo '<script>alert("Please check the checkbox to proceed with payment.");</script>';
    }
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

        .container {
            background-color: #fff;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 85%;
            /* Adjusted to be more close to the sides */
            width: 600px;
            /* Adjusted container width */
            text-align: left;
            /* Align text to the left */
            padding-left: 20px;
            /* Add left padding for better readability */
        }

        h3 {
            margin-top: 0;
            /* Remove default margin */
        }

        p {
            font-size: 16px;
        }

        .pay-button {
            margin-top: 20px;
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

        .pay-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Display driver name -->
        <h3>Driver Name: <?= $driverID ?></h3>

        <p>Total Passengers in Trip: <?= $totalPassengersTrip ?></p>
        <hr>
        <!-- Display request details -->
        <?php if ($requestDetails) : ?>
            <h3>Request Details</h3>

            <p>Passenger Name: <?= $requestDetails['passengerName'] ?></p>
            <p>Pickup Location: <?= $requestDetails['pickupLocation'] ?></p>
            <p>Destination: <?= $requestDetails['destination'] ?></p>
            <p>Number of Passengers: <?= $requestDetails['numberOfPassengers'] ?></p>
            <p>Price: RM <?= $requestDetails['fare']?></p>


            <hr>
            <form id="paymentForm" method="post">
                <input type="checkbox" id="ewallet" name="ewallet"><label for="ewallet">Use e-Wallet to Pay</label>
                <br>
                <!-- Payment button -->
                <button class="pay-button" type="submit" name="payButton">Pay</button>
            </form>

            <script>
                function proceedToPayment() {
                    // Check if the checkbox is checked
                    var checkbox = document.getElementById("ewallet");
                    if (!checkbox.checked) {

                        alert("Please check the checkbox to proceed with payment.");

                    }
                }
            </script>

        <?php else : ?>
            <p>No request details found for the provided request ID.</p>
        <?php endif; ?>
    </div>
</body>

</html>