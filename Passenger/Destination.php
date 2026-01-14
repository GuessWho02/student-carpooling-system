<?php
// Include the db_config.php file to establish a database connection
include '../base.php';
include '../_backArrow.php';
// Start the session
$passengerID = isset($_SESSION['passengerID']) ? $_SESSION['passengerID'] : '';
$pickupLocation = isset($_SESSION['pickupLocation']) ? $_SESSION['pickupLocation'] : '';

// Assume the user selected a destination
// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if the input is set and not empty
    if (isset($_POST['selectedLocation']) && !empty($_POST['selectedLocation'])) {
        $_SESSION['selectedLocation'] = $_POST['selectedLocation'];
        header('Location: timeAndPax.php'); // Redirect to the booking details page
        exit();
    }
}

try {
    $query = "SELECT destination, COUNT(*) AS destination_count 
              FROM passengerRequest 
              GROUP BY destination 
              ORDER BY destination_count DESC 
              LIMIT 3";

    // Prepare and execute the query
    $stmt = $db->prepare($query);
    $stmt->execute();

    // Fetch the results as an associative array
    $suggestedLocations = $stmt->fetchAll(PDO::FETCH_COLUMN);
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
    <title>Passenger Home</title>
    <style>
        #map {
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
            text-align: center;
            max-height: 600px;
            overflow-y: scroll;
        }



        #whereToInput:focus {
            border: 1px solid #007BFF;
            /* Change border color on focus */
        }

        #suggestedLocations {
            list-style-type: none;
            padding: 0;
            margin-bottom: 10px;
            text-align: center;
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
    </style>
</head>

<body>
    <div class="container">
        <header>
            <h1>Choose Your Destination</h1>
        </header>
        <hr width="100%" size="2">

        <div id="fromLabel">
            <p>From: <?php if ($pickupLocation) : ?>
            <div id="pickupLocationLabel">
                <div class="pickupLocation">
                    <span id="pickupLocationIcon">&#128205;</span>
                    <?php echo $pickupLocation; ?>
                </div>
            </div>
        <?php endif; ?></p>
        </div>

        <form method="post" action="">
            <div class="parent">
                <div class='input-box'>
                    <input class='input' required type='text' id='whereToInput' name="selectedLocation" placeholder="">
                    <label class='label' for='whereToInput'>Destination</label>
                    <div id="locationDisplay" style="display: none;"></div>
                </div>
                <div id="map"></div>
            </div>

            <!-- Your suggested locations here -->
            <ul id="suggestedLocations">
                <?php foreach ($suggestedLocations as $location) : ?>
                    <li class="suggestedLocation" onclick="selectLocation('<?php echo $location; ?>')">
                        <?php echo $location; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <button type="button" id="proceedButton" onclick="selectLocation(document.getElementById('whereToInput').value)">Proceed</button>

        </form>

    </div>
    <script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o&libraries=places&callback=initMap"></script>

    <script>
        function selectLocation(location) {
            document.getElementById("whereToInput").value = location;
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
                document.getElementById("whereToInput"), {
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
                document.getElementById("whereToInput").value = place.formatted_address;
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
                            document.getElementById("whereToInput").value = formattedAddress;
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
        };

        function selectLocation(location) {
            document.getElementById("whereToInput").value = location;
            document.querySelector("form").submit();
        }
    </script>
</body>

</html>