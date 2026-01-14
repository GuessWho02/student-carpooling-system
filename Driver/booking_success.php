<?php
include '../base.php';




try {
    // Assume you have the bookingID stored in a session variable
    $bookingID = $_GET['bookingID'];

    // Fetch pick-up address from the database
    $pickupAddressQuery = "
        SELECT pr.pickupLocation
        FROM PassengerRequest pr
        JOIN Bookings b ON pr.requestID = b.requestID
        WHERE b.bookingID = :bookingID
    ";
    $pickupAddressStmt = $db->prepare($pickupAddressQuery);
    $pickupAddressStmt->bindParam(':bookingID', $bookingID, PDO::PARAM_STR);
    $pickupAddressStmt->execute();
    $pickupAddress = $pickupAddressStmt->fetchColumn();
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
    <title><?= $_title ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;

        }

        .popup-container {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 80%;
        }

        .pickup-address {
            margin-bottom: 15px;
        }

        .copy-button {
            background-color: #007BFF;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .view-booking-button {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 15px;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="popup-container">
        <h2>Booking Successful</h2>
        <p class="pickup-address">Pick-up Location: <?= $pickupAddress ?></p>
        <br>
        <!-- Button to copy pick-up address to clipboard -->
        <button class="copy-button" onclick="copyToClipboard()">Copy Pick-up Address</button>
<br><br><br>
        <!-- Button to view booking details -->
        <a href="driver_view.php" class="view-booking-button">View Booking Details</a>
        <br> 
        <br> </div>

    <script>
        function copyToClipboard() {
            // Get the text content of the pick-up address paragraph
            var pickupAddress = document.querySelector('.pickup-address').innerText;

            // Create a temporary input element
            var tempInput = document.createElement('input');
            tempInput.value = pickupAddress;

            // Append the input element to the body
            document.body.appendChild(tempInput);

            // Select the input content
            tempInput.select();
            tempInput.setSelectionRange(0, 99999); /* For mobile devices */

            // Copy the selected text
            document.execCommand('copy');

            // Remove the temporary input element
            document.body.removeChild(tempInput);

            // Display a confirmation message
            alert('Pick-up address copied to clipboard!');
        }
    </script>

</body>

</html>
