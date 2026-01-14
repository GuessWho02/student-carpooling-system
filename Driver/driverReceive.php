<?php
// Assuming you have already established a database connection

// Retrieve the requestID from the URL
$requestID = $_GET['requestID'];

try {
    // Create a PDO connection to the carpooling database
    $db = new PDO('mysql:host=localhost;dbname=fyp', 'root', '', [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Find the driverID associated with the provided requestID
    $driverIDQuery = "SELECT driverID FROM bookings WHERE requestID = :requestID AND bookingStatus = 'On Booking'";
    $driverIDStmt = $db->prepare($driverIDQuery);
    $driverIDStmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
    $driverIDStmt->execute();
    $driverIDResult = $driverIDStmt->fetchColumn();

    if ($driverIDResult) {
        $driverID = $driverIDResult;

        // Find all bookings with the same driverID and bookingStatus = 'On Booking'
        $bookingIDsQuery = "SELECT bookingID FROM bookings WHERE driverID = :driverID AND bookingStatus = 'On Booking'";
        $bookingIDsStmt = $db->prepare($bookingIDsQuery);
        $bookingIDsStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
        $bookingIDsStmt->execute();
        $bookingIDs = $bookingIDsStmt->fetchAll(PDO::FETCH_COLUMN);

        if ($bookingIDs) {
            // Retrieve transactions where type = 'receive' and bookingID in the list of bookingIDs
            $transactionQuery = "SELECT * FROM transaction WHERE type = 'Receive' AND bookingID IN (" . implode(',', array_fill(0, count($bookingIDs), '?')) . ")";
            $transactionStmt = $db->prepare($transactionQuery);
            $transactionStmt->execute($bookingIDs);
            $receivedTransactions = $transactionStmt->fetchAll();

            // Display received transactions in a card-like structure

        } else {
            echo "<p>No bookings found for Driver ID: $driverID with bookingStatus 'On Booking'</p>";
        }
    } else {
        echo "<p>Driver not found for the provided request ID: $requestID</p>";
    }

    // Handle the completion of all bookings when the "Complete All Bookings" button is clicked
    if (isset($_POST['completeAllBookings'])) {
        $driverID = $_POST['driverID'];
        $completeAllBookingsQuery = "UPDATE bookings SET bookingStatus = 'Completed' WHERE driverID = :driverID AND bookingStatus = 'On Booking'";
        $completeAllBookingsStmt = $db->prepare($completeAllBookingsQuery);
        $completeAllBookingsStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
        $completeAllBookingsStmt->execute();

        // Update passenger request status to complete
        $updatePassengerRequestQuery = "UPDATE passengerRequest SET requeststatus = 'Completed' WHERE requestID = :requestID";
        $updatePassengerRequestStmt = $db->prepare($updatePassengerRequestQuery);
        $updatePassengerRequestStmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
        $updatePassengerRequestStmt->execute();

        echo "<script>alert('All bookings marked as completed');</script>";
        header("Location: driver_view.php");
        exit;
    }
} catch (PDOException $e) {
    // If an exception occurs, display an error message
    echo "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Received Transactions</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #1080A7;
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
            text-align: center;
        }

        h2 {
            margin-top: 20px;
        }



        button[type="submit"] {
            display: inline-block;
            padding: 10px 20px;
            background-color: #28a745;
            color: #fff;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            margin-top: 10px;
        }

        button:hover {
            background-color: #45a049;
        }

        .booking-card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            justify-content: space-between;
            text-align: left;
            /* Align content horizontally and vertically */
        }
        .booking-card p {
            margin: 5px 0; /* Add margin to separate lines within each transaction */
        }
    </style>
</head>

<body>

    <div class="container">
        <h2>Received Transactions for Driver ID: <?php echo $driverID; ?></h2>
        <?php if ($receivedTransactions) : ?>
            <?php foreach ($receivedTransactions as $transaction) : ?>
                <div class="booking-card">
                    <p><strong>Transaction ID:</strong><?php echo $transaction['transactionID']; ?></p>
                    <p><strong>Passenger ID:</strong> <?php echo $transaction['passengerID']; ?></p>
                    <p><strong>Booking ID:</strong> <?php echo $transaction['bookingID']; ?></p>
                    <p><strong>Amount:</strong> <?php echo $transaction['amount']; ?></p>
                    <p><strong>Date:</strong> <?php echo $transaction['date']; ?></p>
                </div>
            <?php endforeach; ?>
        <?php else : ?>
            <p>No received transactions found for Driver ID: <?php echo $driverID; ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="driverID" value="<?php echo $driverID; ?>">
            <input type="submit" name="completeAllBookings" value="Complete All Bookings">
        </form>
</body>


</html>