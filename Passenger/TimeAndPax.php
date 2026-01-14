<?php
// Include the db_config.php file to establish a database connection
include '../base.php';
include '../_backArrow.php';

$selectedLocation = isset($_SESSION['selectedLocation']) ? $_SESSION['selectedLocation'] : '';
$pickupLocation = isset($_SESSION['pickupLocation']) ? $_SESSION['pickupLocation'] : '';

$apiKey = "AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o";
$baseFare = 3;
$farePerKm = 1.30;

$result = calculateFare($pickupLocation, $selectedLocation, $apiKey, $baseFare, $farePerKm);

// Access the total fare and distance
$totalFare = $result['totalFare'];
$distanceInKm = $result['distanceInKm'];

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Retrieve and sanitize user inputs
        $passengerID = isset($_SESSION['passengerID']) ? $_SESSION['passengerID'] : '';

        $destination = htmlspecialchars($_POST['destination']); // Sanitize user input
        $pickup = htmlspecialchars($_POST['pickup']); // Sanitize user input
        $numberOfPassengers = $_POST['passengerCount'];
        $date = $_POST['date'];
        $time = $_POST['time'];
        // Set fare rate
        $totalFare = $result['totalFare'];
        $distanceInKm = $result['distanceInKm'];
        // Default fare rate per passenger

        // Count the number of existing requests
        $sqlCount = "SELECT COUNT(*) AS count FROM PassengerRequest";
        $stmtCount = $db->prepare($sqlCount);
        $stmtCount->execute();
        $countResult = $stmtCount->fetch();
        $requestCount = $countResult->count + 1;

        // Generate the request ID based on the count
        $requestID = 'PR' . str_pad($requestCount, 3, '0', STR_PAD_LEFT);

        // Set default requestStatus value
        $requestStatus = 'Requesting';

        // SQL query to insert booking details into the 'PassengerRequest' table
        $sqlRequest = "INSERT INTO PassengerRequest (requestID, passengerID, requestedDate, requestTime, destination, pickupLocation, numberOfPassengers, distance, fare, requestStatus, requestMakeTime)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?,?,?)";

        // Prepare and execute the query
        $stmtRequest = $db->prepare($sqlRequest);
        $stmtRequest->execute([$requestID, $passengerID, $date, $time, $destination, $pickup, $numberOfPassengers, $distanceInKm, $totalFare, $requestStatus, date('Y-m-d H:i:s')]);

        // Set a success message


        header("Location: ../animate/successful.php");
        exit(); // Exit after redirection
    } catch (PDOException $e) {
        // If an exception occurs, set an error message
        $errorMessage = "Error: " . $e->getMessage();
    }
}



?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom, #1080A7 30%, #D9D9D9 30%, #D9D9D9 100%);
            overflow: hidden;
            /* Hide scrollbar */
            height: 100vh;
        }

        header {
            background-color: #1080A7;
            color: white;
            text-align: center;
            padding: 10px;
        }

        #bookingForm {
            position: fixed;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #fff;
            padding: 20px;
            border-radius: 27px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 80%;
            max-height: 85vh;
            overflow-y: auto;
            overflow-x: hidden;
            text-align: center;
        }


        label {
            font-size: 18px;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            display: block;
        }

        /* Style for time input */
        #time {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }

        #date {
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
            width: 100%;
            padding: 10px;
        }


        select,
        input[type="datetime-local"] {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
            outline: none;
        }

        #submitButton {
            background-color: #007BFF;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        #arrowButton {
            position: absolute;
            top: 20px;
            left: 20px;
            background-color: transparent;
            color: black;
            border: none;
            font-size: 24px;
            cursor: pointer;
        }


        .popup-container {
            display: none;
            position: fixed;
            top: 50%;
            left: 0;
            right: 0;
            transform: translateY(-50%);
            background-color: white;
            padding: 20px;
            /* Adjust padding as needed */
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
            z-index: 1000;
            text-align: center;
            margin: 0 auto;
            /* Center the container horizontally */
            max-width: 80%;
            /* Set maximum width for the container */
        }


        .popup-container div {
            margin-top: 20px;
            /* Adjust top margin for the text */
            margin-bottom: 20px;
            /* Adjust bottom margin for the text */
        }
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .popup-container button {
            margin-top: 10px;
            padding: 8px 20px;
            border: none;
            background-color: #007BFF;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }

        .popup-container button.cancel {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #dc3545;
        }
    </style>
</head>

<body>
    <div class="back-button" onclick="goBack()">
        &#9664; Back
    </div>
    <div class="container">
        <form id="bookingForm" method="post" action="">
            <h1>Booking</h1>
            <p>Choose your booking details below:</p><br><!-- HTML -->
            <label for="date">Select Date:</label><br>
            <input type="date" id="date" name="date" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" max="<?php echo date('Y-m-d', strtotime('+1 week')); ?>" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required><br><br>
            <label for="time">Select Arrive Time:</label><br>
            
            <select id="time" name="time" required>
                <?php
                // Set the start and end time
                $startTime = strtotime('07:30');
                $endTime = strtotime('21:00');

                // Loop through each half-hour interval and generate options
                for ($i = $startTime; $i <= $endTime; $i += (30 * 60)) {
                    // Format the time
                    $timeString = date('H:i', $i);

                    // Output the option
                    echo '<option value="' . $timeString . '">' . $timeString . '</option>';
                }
                ?>
            </select>

            <br>
            <input type="hidden" name="destination" value="<?php echo htmlspecialchars($selectedLocation); ?>"><br>
            <input type="hidden" name="pickup" value="<?php echo htmlspecialchars($pickupLocation); ?>">
            <br><br>
            <label for="passengerCount">Number of Passengers:</label><br>
            <select id="passengerCount" name="passengerCount" required>
                <option value="1">1 Passenger</option>
                <option value="2">2 Passengers</option>
                <option value="3">3 Passengers</option>
                <option value="4">4 Passengers</option>
            </select><br>
            <br><br><button id="submitButton" type="button" onclick="showPopup()">Submit Booking</button>
        </form>

        <!-- Pop-up container -->
        <div class="overlay" id="overlay"></div><br><br>
        <div class="popup-container" id="popup-container"><br><br>
           <h2>Booking request Confirmation</h2> <div id="passengerCountMessage"></div>
            
            <button onclick="saveBookingToDatabase()">Confirm</button>
            <button class="cancel" onclick="hidePopup()">X</button>
        </div>
    </div>

    <script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o&libraries=places&callback=initMap"></script>

    <script>
        var overlay = document.getElementById('overlay');
        var popupContainer = document.getElementById('popup-container');
        var passengerCountMessage = document.getElementById('passengerCountMessage');

        function showPopup() {
            // Get the selected values
            var numberOfPassengers = document.getElementById('passengerCount').value;
            var destination = document.querySelector('input[name="destination"]').value;
            var pickup = document.querySelector('input[name="pickup"]').value;
            var date = document.getElementById('date').value;
            var time = document.getElementById('time').value;

            // Assuming you have calculated the total fare and stored it in a variable called $totalFare
            var totalFare = "<?php echo $totalFare; ?>";

            // Construct the confirmation message
            var confirmationMessage = "Number of passengers:   " + numberOfPassengers + "<br><br>";
            confirmationMessage += "Pick-up location:<br> " + pickup + "<br><br>";
            confirmationMessage += "Destination:<br> " + destination + "<br><br>";
            confirmationMessage += "Date:   " + date + "<br><br>";
            confirmationMessage += "Time:   " + time + "<br><br>";
            confirmationMessage += "Total Fare: RM " + totalFare;

            // Display the popup with the confirmation message
            passengerCountMessage.innerHTML = confirmationMessage;
            passengerCountMessage.style.textAlign = 'left'; // Align to the left
            overlay.style.display = 'block';
            popupContainer.style.display = 'block';

            // Create a button element
            var calculateButton = document.createElement('button');
            calculateButton.innerHTML = 'Calculate Fare';
            calculateButton.onclick = function() {
                // Redirect to calculate.php when the button is clicked
                window.location.href = 'calculate.php';
            };

            // Append the button to the popup container
            popupContainer.appendChild(calculateButton);
        }


        function hidePopup() {
            overlay.style.display = 'none';
            popupContainer.style.display = 'none';
        }

        overlay.onclick = hidePopup;

        function saveBookingToDatabase() {
            var form = document.getElementById('bookingForm');
            form.submit();
            hidePopup();
        }
    </script>

</body>

</html>