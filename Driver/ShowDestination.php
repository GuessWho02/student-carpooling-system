<?php
include '../base.php';
include '../_backArrow.php'
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Destination</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #1080A7;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            padding: 20px;
            background-color: #fff;

            border-radius: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 80%;

        }

        h1 {
            margin-bottom: 20px;
        }

        p {
            margin-bottom: 10px;
        }

        .copy-icon {
            margin-left: 5px;
            cursor: pointer;
        }

        a {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: #fff;
            text-decoration: none;
            border-radius: 15px;
            transition: background-color 0.3s ease;
            margin-top: 10px;
        }

        a:hover {
            background-color: #0056b3;
        }

        /* Button style */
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

        button[type="submit"]:hover {
            background-color: #218838;
        }

        #map {
            height: 400px;
            width: 100%;
            margin-top: 20px;
            /* Adjust margin as needed */
        }
    </style>
</head>

<!-- Your HTML content here -->
<div class="container">
    <h1>Destination</h1>

    <div id="map"></div>
    <?php
    // Assuming you have already established a database connection

    // Retrieve the requestID from the URL
    $requestID = $_GET['requestID'];
    if (isset($_SESSION['current_address'])) {
        // Retrieve the address from the session variable
        $currentAddress = $_SESSION['current_address'];
    } else {
        // Handle case when current address is not set
        $currentAddress = '';
    }

    try {
        // Query to fetch the destination based on requestID
        $query = "SELECT destination FROM PassengerRequest WHERE requestID = :requestID";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch();

        if ($result) {
            // Destination found, display it
            $destination = $result->destination;
    ?>
            <p>Destination: <?= $destination ?><span class="copy-icon" onclick="copyToClipboard('<?= $destination ?>')">📋</span></p>
            <div id="distance-duration">
                <h2 id="distance"></h2>
                <h2 id="duration"></h2>
            </div>
            <!-- Construct the Google Maps link -->
            <?php
            $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($destination);
            ?>
            <p><a href="<?= $googleMapsUrl ?>" target="_blank">View Destination on Google Maps</a></p>

            <!-- Construct the Waze link -->

            <!-- Add button to change all bookings and requests to "Arrive" -->
            <form action="arrive.php" method="post">
                <input type="hidden" name="requestID" value="<?= $requestID ?>">
                <button type="submit">We are Arrive</button>
            </form>

            <!-- Display distance and duration -->

        <?php
        } else {
            // Destination not found for the given requestID 
        ?>
            <p>Destination not found</p>
    <?php
        }
    } catch (PDOException $e) {
        // If an exception occurs, display an error message
        echo "<p>Error: " . $e->getMessage() . "</p>";
    }
    ?>
</div>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o&callback=initMap" async defer></script>

<script>
    // Initialize the map
    function initMap() {
        // Retrieve the current address and destination from PHP
        var currentAddress = '<?php echo $currentAddress; ?>';
        var destination = '<?php echo $destination; ?>';

        // Create a new map centered at the current address
        var map = new google.maps.Map(document.getElementById('map'), {
            zoom: 12, // Adjust zoom level as needed
            center: {
                lat: 0,
                lng: 0
            } // Center of the map, will be updated after geocoding
        });

        // Geocode the current address
        var geocoder = new google.maps.Geocoder();
        geocoder.geocode({
            'address': currentAddress
        }, function(results, status) {
            if (status === 'OK' && results[0]) {
                // Update the map center
                map.setCenter(results[0].geometry.location);

                // Add a marker for the current address
                new google.maps.Marker({
                    map: map,
                    position: results[0].geometry.location,
                    label: 'C', // Label for the marker
                    title: 'Current Address'
                });

                // Geocode the destination
                geocoder.geocode({
                    'address': destination
                }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        // Add a marker for the destination
                        new google.maps.Marker({
                            map: map,
                            position: results[0].geometry.location,
                            label: 'D', // Label for the marker
                            title: 'Destination'
                        });

                        // Display route from current address to destination
                        var directionsService = new google.maps.DirectionsService();
                        var directionsRenderer = new google.maps.DirectionsRenderer({
                            map: map,
                            suppressMarkers: true // Suppress default markers
                        });
                        directionsService.route({
                            origin: currentAddress,
                            destination: destination,
                            travelMode: 'DRIVING'
                        }, function(response, status) {
                            if (status === 'OK') {
                                // Display the route on the map
                                directionsRenderer.setDirections(response);
                                // Calculate and display distance and duration
                                var route = response.routes[0];
                                var distance = 0;
                                var duration = 0;
                                for (var i = 0; i < route.legs.length; i++) {
                                    distance += route.legs[i].distance.value;
                                    duration += route.legs[i].duration.value;
                                }
                                document.getElementById('distance').innerText = 'Distance: ' + (distance / 1000).toFixed(2) + ' km';
                                document.getElementById('duration').innerText = 'Duration: ' + (duration / 60).toFixed(0) + ' minutes';
                            } else {
                                console.error('Directions request failed due to ' + status);
                            }
                        });
                    } else {
                        console.error('Geocode was not successful for the following reason: ' + status);
                    }
                });
            } else {
                console.error('Geocode was not successful for the following reason: ' + status);
            }
        });

    }

    // Function to copy text to clipboard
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
</script>

</body>

</html>