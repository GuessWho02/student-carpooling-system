<?php
// Assuming you have already established a database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve the requestID from the form submission
    $requestID = $_POST['requestID'];

    try {
        // Create a PDO connection to the carpooling database
        $db = new PDO('mysql:host=localhost;dbname=fyp', 'root', '', [
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
        ]);

        // Set the PDO error mode to exception
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Get the driver ID associated with the provided request ID
        $driverQuery = "SELECT driverID FROM bookings WHERE requestID = :requestID LIMIT 1";
        $driverStmt = $db->prepare($driverQuery);
        $driverStmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
        $driverStmt->execute();
        $driverResult = $driverStmt->fetch();

        if ($driverResult) {
            $driverID = $driverResult->driverID;

            // Get all requestIDs for the same driver with bookingStatus 'On Booking'
            $requestIDsQuery = "SELECT requestID FROM bookings WHERE driverID = :driverID AND bookingStatus = 'On Booking'";
            $requestIDsStmt = $db->prepare($requestIDsQuery);
            $requestIDsStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
            $requestIDsStmt->execute();
            $requestIDs = $requestIDsStmt->fetchAll(PDO::FETCH_COLUMN);

            if ($requestIDs) {
                // Check if all requests have requestStatus 'Paid'
                $allRequestsPaid = true;
                foreach ($requestIDs as $reqID) {
                    $checkPaidQuery = "SELECT requestStatus FROM PassengerRequest WHERE requestID = :reqID";
                    $checkPaidStmt = $db->prepare($checkPaidQuery);
                    $checkPaidStmt->bindParam(':reqID', $reqID, PDO::PARAM_STR);
                    $checkPaidStmt->execute();
                    $requestStatus = $checkPaidStmt->fetchColumn();

                    if ($requestStatus !== 'Paid') {
                        $allRequestsPaid = false;
                        break;
                    }
                }

                if ($allRequestsPaid) {
                    // Update the request status for each booking
                    foreach ($requestIDs as $bookingRequestID) {
                        $updateRequestQuery = "UPDATE PassengerRequest SET requestStatus = 'Arrive' WHERE requestID = :requestID";
                        $updateRequestStmt = $db->prepare($updateRequestQuery);
                        $updateRequestStmt->bindParam(':requestID', $bookingRequestID, PDO::PARAM_STR);
                        $updateRequestStmt->execute();
                    }

                    // Display success message
                    echo "Request statuses updated successfully. <br>";
                    // Provide a button to redirect to driverReceive.php with requestID in the URL
                    echo "<button onclick=\"location.href='driverReceive.php?requestID=$requestID'\">Go to Driver Receive</button>";
                    // Display additional message
                    echo "<p>This booking will be completed in 5 minutes.</p>";
                    exit(); // Ensure that subsequent code is not executed after redirection
                } else {
                    echo "Cannot update. Not all requests have a status of 'Paid'.";
                }
            } else {
                echo "No bookings found for the driver.";
            }
        } else {
            echo "Driver not found for the provided request ID.";
        }
    } catch (PDOException $e) {
        // If an exception occurs, display an error message
        echo "Error: " . $e->getMessage();
    }
}
?>
