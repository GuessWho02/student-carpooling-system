<?php
// Include the database connection file
include '../base.php';
include '../_backArrow.php';


// Initialize variables to avoid undefined variable warnings
$requestedDate = $requestTime = $destination = $pickupLocation = $numberOfPassengers = '';

// Check if requestID is provided in the URL
if (isset($_GET['requestID'])) {
    // Get the requestID from the URL
    $requestID = $_GET['requestID'];

    // Fetch the passenger request details from the database
    $stmt = $db->prepare("SELECT requestedDate, requestTime, destination, pickupLocation, numberOfPassengers FROM passengerrequest WHERE requestID = ?");
    $stmt->execute([$requestID]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($request) {
        $requestedDate = $request['requestedDate'];
        $requestTime = $request['requestTime'];
        $destination = $request['destination'];
        $pickupLocation = $request['pickupLocation'];
        $numberOfPassengers = $request['numberOfPassengers'];
    } else {
        echo "No request found with the provided requestID.";
        exit;
    }

    // Check if form is submitted
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Check if all required fields are provided
        if (isset($_POST['requestedDate']) && isset($_POST['requestTime']) && isset($_POST['destination']) && isset($_POST['pickupLocation']) && isset($_POST['numberOfPassengers'])) {
            // Get the form data
            $requestedDate = $_POST['requestedDate'];
            $requestTime = $_POST['requestTime'];
            $destination = $_POST['destination'];
            $pickupLocation = $_POST['pickupLocation'];
            $numberOfPassengers = $_POST['numberOfPassengers'];

            $apiKey = "AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o";
            $baseFare = 3;
            $farePerKm = 1.30;

            $result = calculateFare($pickupLocation, $destination, $apiKey, $baseFare, $farePerKm);

            // Access the total fare and distance
            $totalFare = $result['totalFare'];
            $distanceInKm = $result['distanceInKm'];


            // Update the passenger request in the database
            $stmt = $db->prepare("UPDATE passengerrequest SET requestedDate = ?, requestTime = ?, destination = ?, pickupLocation = ?, numberOfPassengers = ?, fare = ?, distance = ? WHERE requestID = ?");
            if ($stmt->execute([$requestedDate, $requestTime, $destination, $pickupLocation, $numberOfPassengers, $totalFare, $distanceInKm, $requestID])) {
                header('Location:../animate/editSuccessful.php');
            } else {
                $errorInfo = $stmt->errorInfo();
                echo "<script>alert('Error updating request: {$errorInfo[2]}');</script>";
            }
        } else {
            echo "<script>alert('Please provide all required fields.');</script>";
        }
    }
} else {
    echo "<script>alert('RequestID not provided.');</script>";
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Passenger Request</title>
</head>
<style>
    #map {
        height: 150px;
        width: 100%;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    #map2 {
        height: 150px;
        width: 100%;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    body {
        --bg: #161d27;
        --primary-font: #4377cb;
        --default-font: black;
        --border: #f1f1f1;
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        background: linear-gradient(to bottom, #1080A7 30%, #D9D9D9 30%, #D9D9D9 100%);
        overflow: hidden;
        /* Hide scrollbar */
        height: 100vh;
        /* Make sure the body takes the full height of the viewport */
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .container {
        background-color: #fff;
        padding: 20px;
        border-radius: 27px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        max-width: 400px;
        width: 85%;
        max-height: 600px;
        overflow-y: scroll;
        /* Set maximum height to 90% of the viewport height */

        /* Add vertical scrollbar if content overflows */
        text-align: center;

    }



    #Destination:focus {
        border: 1px solid #007BFF;
        /* Change border color on focus */
    }

    #pickupLocation:focus {
        border: 1px solid #007BFF;
        /* Change border color on focus */
    }

    #suggestedLocations {
        list-style-type: none;
        padding: 0;
        margin-bottom: 10px;
        text-align: center;
    }

    .submit-button {
        background-color: #007BFF;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

    .submit-button:hover {
        background-color: #0056b3;
        /* Change the background color on hover */
    }


    .suggestedLocation {
        background-color: #D9D9D9;
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 5px;
        position: relative;
        cursor: pointer;
    }

    .arrowIcon {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        width: 20px;
        height: 20px;
        background: url('arrow_icon.png') no-repeat center center;
        background-size: cover;
    }

    .input-box {
        position: relative;
        margin: 20px 0;
        font-size: 1.5rem;
        font-family: 'Poppins', sans-serif;
        font-weight: 300;
        color: var(--primary-font);
    }

    .input {
        all: unset;
        color: var(--default-font);
        padding: 1rem;
        border: 2px solid var(--border);
        border-radius: 15px;
        transition: 300ms cubic-bezier(0.4, 0, 0.2, 1);
        width: 100%;
        box-sizing: border-box;
    }

    .label {
        position: absolute;
        top: 50%;
        left: 1rem;
        transform: translateY(-50%);
        color: var(--default-font);
        pointer-events: none;
        transition: 300ms cubic-bezier(0.4, 0, 0.2, 1);
    }



    .input:focus {
        border: 2px solid var(--primary-font);
        color: var(--primary-font);
        color: var(--default-font);
    }

    .input:is(:focus, :valid)~label {
        transform: translateY(-145%) scale(0.9);
        background-color: #fff;
        padding-inline: 0.5rem;
    }

    #proceedButton {
        background-color: #007BFF;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        margin-top: 10px;
    }

    #requestedDate {
        border: 1px solid #ccc;
        border-radius: 5px;
        font-size: 16px;
        width: 100%;
        padding: 10px;
    }

    #requestTime {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
        font-size: 16px;
    }

    select {
        width: 100%;
        padding: 10px;
        margin: 5px 0;
        box-sizing: border-box;
        border: 1px solid #ccc;
        border-radius: 5px;
        outline: none;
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

    .popup-container h2 {
        margin-top: 30px;
        display: inline-block;
        /* or block */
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

<body>
    <div class="container">
        <h2>Edit Passenger Request</h2>

        <form method="post">
            <input type="hidden" name="requestID" value="<?php echo $requestID; ?>">
            <label for="requestedDate">Select Date:</label>
            <input type="date" id="requestedDate" name="requestedDate" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" max="<?php echo date('Y-m-d', strtotime('+1 week')); ?>" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required><br><br>

            <label for="requestTime">Select Arrive Time:</label><br>
            <select id="requestTime" name="requestTime" required>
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

            <div>
                <label for="numberOfPassengers">Number of Passengers:</label>
                <select id="numberOfPassengers" name="numberOfPassengers" required>
                    <option value="1" <?php if ($numberOfPassengers == 1) echo 'selected'; ?>>1 Passenger</option>
                    <option value="2" <?php if ($numberOfPassengers == 2) echo 'selected'; ?>>2 Passengers</option>
                    <option value="3" <?php if ($numberOfPassengers == 3) echo 'selected'; ?>>3 Passengers</option>
                    <option value="4" <?php if ($numberOfPassengers == 4) echo 'selected'; ?>>4 Passengers</option>
                </select>
            </div>

            <div class="parent">
                <div class='input-box'>
                    <input class='input' required type='text' id='destination' name="destination" placeholder="" value="<?php echo htmlspecialchars($destination); ?>">

                    <label class='label' for='destination'>Destination</label>
                    <div id="locationDisplay" style="display: none;"></div>
                </div>
                <div id="map"></div>
            </div>

            <div class="parent">
                <div class='input-box'>
                    <input class='input' required type='text' id='pickupLocation' name="pickupLocation" placeholder="" value="<?php echo htmlspecialchars($pickupLocation); ?>">
                    <label class='label' for='pickupLocation'>Pick Up Location</label>
                    <div id="pickupLocationDisplay" style="display: none;"></div>
                </div>
                <div id="map2"></div>
            </div>

            <button id="submit-button" class="submit-button" type="button" onclick="showPopup()">Submit Edit</button>
        </form>
    </div>


    <div class="overlay" id="overlay"></div>
    <div class="popup-container" id="popup-container">
        <h2>Booking request Confirmation</h2>
        <div id="passengerCountMessage"></div>
        <!-- Button for confirming the booking -->
        <button onclick="confirmBooking()">Confirm</button>
        <button class="cancel" onclick="hidePopup()">Cancel</button>
    </div>
    <script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o&libraries=places&callback=initMap"></script>
    <script>
        // Your JavaScript code
    </script>
</body>
<script>
    function selectLocation(location) {
        document.getElementById("Destination").value = location;
        document.querySelector("form").submit();
    }
    let autocomplete;

    function initMap() {
        const setapak = {
            lat: 3.1988,
            lng: 101.7215
        }; // Setapak coordinates

        const map = new google.maps.Map(document.getElementById("map"), {
            center: setapak, // Set default center to Setapak
            zoom: 15,
        });

        const geocoder = new google.maps.Geocoder();

        // Create a LatLngBounds object to define the bounds around Setapak
        const setapakBounds = new google.maps.LatLngBounds(
            new google.maps.LatLng(3.19, 101.71), // Southwest corner
            new google.maps.LatLng(3.21, 101.73) // Northeast corner
        );

        // Create an autocomplete object for the address input field
        const autocomplete = new google.maps.places.Autocomplete(
            document.getElementById("destination"), {
                types: ["address"], // Restrict autocomplete to addresses
                bounds: setapakBounds // Set the bounds for autocomplete suggestions
            }
        );

        // Attach an event listener to the autocomplete object
        autocomplete.addListener("place_changed", function() {
            // Get the selected place from the autocomplete object
            const place = autocomplete.getPlace();
            if (!place.geometry) {
                window.alert("No details available for input: '" + place.name + "'");
                return;
            }

            // If the selected place has a geometry, display its address and location
            if (place.geometry.viewport) {
                map.fitBounds(place.geometry.viewport);
            } else {
                map.setCenter(place.geometry.location);
                map.setZoom(17);
            }

            // Display the formatted address above the map
            document.getElementById("locationDisplay").innerText = place.formatted_address;

            // Set the value of the input field with the formatted address
            document.getElementById("destination").value = place.formatted_address;
        });

        // Add a click event listener to the map
        map.addListener('click', function(event) {
            // When the map is clicked, retrieve the clicked coordinates
            const clickedLocation = {
                lat: event.latLng.lat(),
                lng: event.latLng.lng()
            };

            // Use the Geocoder to get the address of the clicked location
            geocoder.geocode({
                location: clickedLocation
            }, function(results, status) {
                if (status === "OK") {
                    if (results[0]) {
                        // Get the formatted address
                        const formattedAddress = results[0].formatted_address;

                        // Display the formatted address above the map
                        document.getElementById("locationDisplay").innerText = formattedAddress;

                        // Set the value of the input field with the formatted address
                        document.getElementById("destination").value = formattedAddress;
                    } else {
                        window.alert("No address found for this location.");
                    }
                } else {
                    window.alert("Geocoder failed due to: " + status);
                }
            });
        });
    }

    function initMap2() {
        const setapak = {
            lat: 3.1988,
            lng: 101.7215
        }; // Setapak coordinates

        const map2 = new google.maps.Map(document.getElementById("map2"), {
            center: setapak, // Set default center to Setapak
            zoom: 15,
        });

        const geocoder = new google.maps.Geocoder();

        // Create a LatLngBounds object to define the bounds around Setapak
        const setapakBounds = new google.maps.LatLngBounds(
            new google.maps.LatLng(3.19, 101.71), // Southwest corner
            new google.maps.LatLng(3.21, 101.73) // Northeast corner
        );

        // Create an autocomplete object for the address input field
        const autocomplete = new google.maps.places.Autocomplete(
            document.getElementById("pickupLocation"), {
                types: ["address"], // Restrict autocomplete to addresses
                bounds: setapakBounds // Set the bounds for autocomplete suggestions
            }
        );

        // Attach an event listener to the autocomplete object
        autocomplete.addListener("place_changed", function() {
            // Get the selected place from the autocomplete object
            const place = autocomplete.getPlace();
            if (!place.geometry) {
                window.alert("No details available for input: '" + place.name + "'");
                return;
            }

            // If the selected place has a geometry, display its address and location
            if (place.geometry.viewport) {
                map2.fitBounds(place.geometry.viewport);
            } else {
                map2.setCenter(place.geometry.location);
                map2.setZoom(17);
            }

            // Display the formatted address above the map
            document.getElementById("locationDisplay").innerText = place.formatted_address;

            // Set the value of the input field with the formatted address
            document.getElementById("pickupLocation").value = place.formatted_address;
        });

        // Add a click event listener to the map
        map2.addListener('click', function(event) {
            // When the map is clicked, retrieve the clicked coordinates
            const clickedLocation = {
                lat: event.latLng.lat(),
                lng: event.latLng.lng()
            };

            // Use the Geocoder to get the address of the clicked location
            geocoder.geocode({
                location: clickedLocation
            }, function(results, status) {
                if (status === "OK") {
                    if (results[0]) {
                        // Get the formatted address
                        const formattedAddress = results[0].formatted_address;

                        // Display the formatted address above the map
                        document.getElementById("locationDisplay").innerText = formattedAddress;

                        // Set the value of the input field with the formatted address
                        document.getElementById("pickupLocation").value = formattedAddress;
                    } else {
                        window.alert("No address found for this location.");
                    }
                } else {
                    window.alert("Geocoder failed due to: " + status);
                }
            });
        });
    }

    // Call the initMap function when the page loads
    window.onload = function() {
        initMap();
        initMap2(); // Call the second map initialization function
    };


    function selectLocation(location) {
        document.getElementById("pickupLocation").value = location;
        document.querySelector("form").submit();
    }


    var overlay = document.getElementById('overlay');
    var popupContainer = document.getElementById('popup-container');
    var passengerCountMessage = document.getElementById('passengerCountMessage');

    function showPopup() {
        // Code to fill in the details in the popup
        // You can fetch values from form fields and display them in the popup
        // For example:

        var numberOfPassengers = document.getElementById('numberOfPassengers').value;
        var destination = document.getElementById('destination').value;
        var pickupLocation = document.getElementById('pickupLocation').value;
        var requestedDate = document.getElementById('requestedDate').value;
        var requestTime = document.getElementById('requestTime').value;




        var confirmationMessage = "<strong>Number of Passengers: </strong>" + numberOfPassengers + "<br><br>";
        confirmationMessage += "<strong>Destination:</strong> " + destination + "<br><br>";
        confirmationMessage += "<strong>Pickup Location: </strong>" + pickupLocation + "<br><br>";
        confirmationMessage += "<strong>Requested Date:</strong> " + requestedDate + "<br><br>";
        confirmationMessage += "<strong>Request Time:</strong> " + requestTime + "<br><br>";


        document.getElementById('passengerCountMessage').innerHTML = confirmationMessage;
        passengerCountMessage.innerHTML = confirmationMessage;
        passengerCountMessage.style.textAlign = 'left'; // Align to the left
        overlay.style.display = 'block';
        popupContainer.style.display = 'block';
        // Show the popup
        document.getElementById('overlay').style.display = 'block';
        document.getElementById('popup-container').style.display = 'block';
    }

    function hidePopup() {
        // Hide the popup
        document.getElementById('overlay').style.display = 'none';
        document.getElementById('popup-container').style.display = 'none';
    }

    function confirmBooking() {
        // Submit the form when the booking is confirmed
        document.querySelector('form').submit();
    }


    // Function to calculate fare
    function calculateFare(pickupLocation, destination, apiKey, baseFare, farePerKm) {
        getDistance(pickupLocation, destination, apiKey)
            .then(distance => {
                // Calculate total distance
                let distanceInKm = 0;
                if (distance !== false) {
                    distanceInKm = Math.round(distance / 1000, 2);
                }

                // Calculate total fare
                let totalFare = baseFare + (distanceInKm * farePerKm);
                // Round total fare
                totalFare = Math.round(totalFare, 2);

                // Return an object containing total fare and distance
                return {
                    totalFare: totalFare,
                    distanceInKm: distanceInKm
                };
            })
            .catch(error => {
                console.error('Error calculating fare:', error);
                return false;
            });
    }

    // Function to get distance from Google Maps API
    function getDistance(origin, destination, apiKey) {
        const url = `https://maps.googleapis.com/maps/api/distancematrix/json?origins=${encodeURIComponent(origin)}&destinations=${encodeURIComponent(destination)}&key=${apiKey}`;

        return fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'OK') {
                    return data.rows[0].elements[0].distance.value; // Distance in meters
                } else {
                    throw new Error('Error fetching distance from Google Maps API');
                }
            })
            .catch(error => {
                console.error('Error getting distance:', error);
                return false;
            });
    }
</script>

</html>