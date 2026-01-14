<?php
include '../driverFooter.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Details</title>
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

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #dddddd;
            text-align: left;
            padding: 8px;
        }

        th {
            background-color: #f2f2f2;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        button {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 4px;
            margin-top: 20px;
        }

        button:hover {
            background-color: #45a049;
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

        .popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
            z-index: 9999;
        }
    </style>
</head>

<body>
    <div class="container" id="requestDetails">
        <?php
        // Assuming you have already established a database connection

        // Display table of request details
        echo "<h2>Request Details</h2>";
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Name</th><th>Pick Up</th><th>Status</th></tr>";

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
                        // Display the request details for each request
                        foreach ($requestIDs as $reqID) {
                            $getRequestDetailsQuery = "SELECT pr.requestID, pr.pickupLocation, p.name, pr.requestStatus 
                                                       FROM PassengerRequest pr 
                                                       INNER JOIN passenger p ON pr.passengerID = p.passengerID 
                                                       WHERE pr.requestID = :reqID";
                            $getRequestDetailsStmt = $db->prepare($getRequestDetailsQuery);
                            $getRequestDetailsStmt->bindParam(':reqID', $reqID, PDO::PARAM_STR);
                            $getRequestDetailsStmt->execute();
                            $requestDetails = $getRequestDetailsStmt->fetch(PDO::FETCH_ASSOC);

                            // Display each request detail row
                            echo "<tr>";
                            echo "<td>{$requestDetails['requestID']}</td>";
                            echo "<td>{$requestDetails['name']}</td>"; // Display passenger name instead of requestID
                            echo "<td>{$requestDetails['pickupLocation']}</td>";
                            echo "<td>{$requestDetails['requestStatus']}</td>";
                            echo "</tr>";
                        }

                        // Check if all request statuses are "Paid"
                        $allPaid = true;
                        foreach ($requestIDs as $reqID) {
                            $getStatusQuery = "SELECT requestStatus FROM PassengerRequest WHERE requestID = :reqID";
                            $getStatusStmt = $db->prepare($getStatusQuery);
                            $getStatusStmt->bindParam(':reqID', $reqID, PDO::PARAM_STR);
                            $getStatusStmt->execute();
                            $status = $getStatusStmt->fetchColumn();

                            if ($status !== 'Paid') {
                                $allPaid = false;
                                break; // Exit loop if any status is not "Paid"
                            }
                        }

                        // Display the update button if all request statuses are "Paid"
                        if ($allPaid) {
                            echo "<form id='updateForm'>";
                            echo "<input type='hidden' name='requestID' value='{$requestID}'>";
                            echo "<button type='submit'>Update Status</button>";
                            echo "</form>";
                        } else {
                            echo "<p>All passengers must pay before you continue.</p>";
                            echo "<p>Please remind all passengers.</p>";
                            ?><button onclick="refreshPage()">Refresh Page</button><?php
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
        } else {
            // If no form submission, display placeholder cells in the table
            echo "<tr><td colspan='4'>No request details available.</td></tr>";
        }
        ?>
    </div>

    <script>
        // JavaScript for handling form submission via AJAX
        document.getElementById('updateForm').addEventListener('submit', function(event) {
            event.preventDefault(); // Prevent the default form submission
            var form = this;

            // Create a new FormData object from the form
            var formData = new FormData(form);

            // Send an AJAX request to update_status.php
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'update_status.php', true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    // Update the content of the requestDetails div with the response from update_status.php
                    document.getElementById('requestDetails').innerHTML = xhr.responseText;
                } else {
                    // Display an error message if the request fails
                    console.error('Request failed. Status: ' + xhr.status);
                }
            };
            xhr.send(formData);
        });

        var requestStatus = "<?php echo $requestDetails['requestStatus']; ?>";
        if (requestStatus !== 'Paid') {
            document.getElementById('popup').style.display = 'block';
        }

        // Function to close the pop-up
        function closePopup() {
            document.getElementById('popup').style.display = 'none';
        }
        function refreshPage() {
    location.reload();
}
    </script>
</body>

</html>