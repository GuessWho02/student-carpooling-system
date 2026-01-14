<?php
// Assuming you have already established a database connection
include '../base.php';
include 'saveCurrentAddress.php';
include '../alertFunction.php';
include '../_backArrow.php';
$driverID = 'D001';
// Retrieve the current address from the session variable
$currentAddress = isset($_SESSION['current_address']) ? $_SESSION['current_address'] : '';

// Retrieve all bookings in progress for the driver grouped by destination
$bookingQuery = "
    SELECT b.bookingID, pr.passengerID, p.name, pr.pickupLocation, pr.destination, pr.numberOfPassengers, b.requestID, pr.requestStatus
    FROM bookings b
    JOIN PassengerRequest pr ON b.requestID = pr.requestID
    JOIN Passenger p ON pr.passengerID = p.passengerID
    WHERE b.driverID = :driverID AND b.bookingStatus = 'On Booking'
    ORDER BY pr.destination
";
$bookingStmt = $db->prepare($bookingQuery);
$bookingStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
$bookingStmt->execute();
$bookings = $bookingStmt->fetchAll(PDO::FETCH_ASSOC);

// Array to store pickup locations including the current address

// Retrieve pickup locations for each booking
foreach ($bookings as $booking) {
    $pickupLocations[] = $booking['pickupLocation'];
}
?>
<!DOCTYPE html>
<html lang="en">
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Maps - Pickup Locations</title>
    <style>
        /* Set the height of the map */
        #map {
            height: 400px;
            width: 100%;
        }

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

        .pickup-button {
            margin: 5px;
            padding: 10px;
            background-color: #007BFF;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .pickup-button:hover {
            background-color: #0056b3;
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
    </style>
</head>

<body>
    <!-- Create a div to hold the map -->
    <div class="container">
        <h1>Pickup Locations</h1>
        <!-- Create a div to hold the map -->
        <div id="map"></div>
        <h3>Select One Pick Up Address</h3>
        <!-- Create buttons for each pickup location -->
        <div id="pickup-buttons"></div>
        
    </div>
    <!-- Include the Google Maps API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o&callback=initMap" async defer></script>
    <script>
        function initMap() {
            // Retrieve the current address and pickup locations
            var currentAddress = '<?php echo $currentAddress; ?>';
            var pickupLocations = <?php echo json_encode($pickupLocations); ?>;

            // Create a map centered at the current address
            var map = new google.maps.Map(document.getElementById('map'), {
                zoom: 16,
                center: {
                    lat: 0,
                    lng: 0
                }
            });

            // Geocode the current address
            var geocoder = new google.maps.Geocoder();
            geocoder.geocode({
                'address': currentAddress
            }, function(results, status) {
                if (status === 'OK' && results[0]) {
                    map.setCenter(results[0].geometry.location);

                    // Add a marker for the current address
                    new google.maps.Marker({
                        map: map,
                        position: results[0].geometry.location,
                        label: 'D', // Label for the marker
                        title: 'Current Address'
                    });
                } else {
                    console.error('Geocode was not successful for the following reason: ' + status);
                }
            });
            pickupLocations.forEach(function(location) {
                // Geocode the pickup location
                geocoder.geocode({
                    'address': location
                }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        // Add a marker for the pickup location
                        new google.maps.Marker({
                            map: map,
                            position: results[0].geometry.location,
                            label: 'P', // Label for the marker
                            title: 'Pickup Location: ' + location
                        });
                    } else {
                        console.error('Geocode was not successful for the following reason: ' + status);
                    }
                });
            });
            var pickupIndex = -1;
            // Create buttons for each pickup location
            var pickupButtonsContainer = document.getElementById('pickup-buttons');
            
            pickupLocations.forEach(function(location, index) {
                var button = document.createElement('button');
                button.textContent = location;
                button.classList.add('pickup-button');

                // Add click event listener to the button
                button.addEventListener('click', function() {
                    // Update the selected pickup index
                    pickupIndex = index;
                    console.log('Selected pickup index:', pickupIndex); // Add this line for debugging
                    // Geocode the pickup location
                    geocoder.geocode({
                        'address': location
                    }, function(results, status) {
                        if (status === 'OK' && results[0]) {
                            // Update the map center
                            map.setCenter(results[0].geometry.location);

                            // Clear previous markers and routes
                            clearMarkers();
                            clearRoutes();

                            // Add a marker for the pickup location
                            var pickupMarker = new google.maps.Marker({
                                map: map,
                                position: results[0].geometry.location,
                                label: 'P', // Label for the marker
                                title: location
                            });
                            selectedPickupButton.style.display = 'block';
                            // Display route from current address to pickup location
                            calculateAndDisplayRoute(map, currentAddress, location);
                        } else {
                            console.error('Geocode was not successful for the following reason: ' + status);
                        }
                    });
                });

                // Append the button to the container
                pickupButtonsContainer.appendChild(button);
            });


            // Create a button to open Google Maps with the selected pickup location
            var selectedPickupButton = document.createElement('button');
            selectedPickupButton.textContent = 'Open Selected Pickup Location in Google Maps';
            selectedPickupButton.classList.add('pickup-button');
            pickupButtonsContainer.appendChild(selectedPickupButton);
            selectedPickupButton.style.display = 'none';
            selectedPickupButton.style.margin = '0 auto';
            // Add event listener for the selected pickup button
            selectedPickupButton.addEventListener('click', function() {
                if (pickupIndex !== -1) {
                    var selectedPickupLocation = pickupLocations[pickupIndex];
                    var selectedPickupLink = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(selectedPickupLocation);
                    window.open(selectedPickupLink, '_blank');
                } else {
                    showAlert("error");
                }
            });



            // Array to store map markers and routes
            var mapMarkers = [];
            var mapRoutes = [];
            var infoWindow = null;

            // Function to clear markers
            function clearMarkers() {
                mapMarkers.forEach(function(marker) {
                    marker.setMap(null);
                });
                mapMarkers = [];
            }

            // Function to clear routes
            function clearRoutes() {
                mapRoutes.forEach(function(route) {
                    route.setMap(null);
                });
                mapRoutes = [];
            }

            // Function to clear infoWindow
            function clearInfoWindow() {
                if (infoWindow) {
                    infoWindow.close();
                }
            }

            // Function to calculate and display route
            function calculateAndDisplayRoute(map, origin, destination) {
                var directionsService = new google.maps.DirectionsService();
                var directionsRenderer = new google.maps.DirectionsRenderer({
                    map: map,
                    suppressMarkers: true // Suppress default markers
                });

                directionsService.route({
                    origin: origin,
                    destination: destination,
                    travelMode: 'DRIVING'
                }, function(response, status) {
                    if (status === 'OK') {
                        // Clear previous markers, routes, and infoWindow
                        clearMarkers();
                        clearRoutes();
                        clearInfoWindow();

                        // Display the route on the map
                        directionsRenderer.setDirections(response);
                        mapRoutes.push(directionsRenderer);

                        // Extract distance and duration
                        var route = response.routes[0];
                        var distance = 0;
                        var duration = 0;
                        route.legs.forEach(function(leg) {
                            distance += leg.distance.value;
                            duration += leg.duration.value;
                        });

                        // Convert distance to miles and duration to minutes
                        distance = (distance / 1609.344).toFixed(1); // 1 mile = 1609.344 meters
                        duration = (duration / 60).toFixed(); // 1 minute = 60 seconds

                        // Display distance and duration
                        infoWindow = new google.maps.InfoWindow({
                            content: 'Distance: ' + distance + ' miles<br>Duration: ' + duration + ' minutes'
                        });

                        var bounds = new google.maps.LatLngBounds();
                        route.legs.forEach(function(leg) {
                            leg.steps.forEach(function(step) {
                                step.lat_lngs.forEach(function(lat_lng) {
                                    bounds.extend(lat_lng);
                                });
                            });
                        });
                        infoWindow.setPosition(bounds.getCenter());
                        infoWindow.open(map);
                    } else {
                        console.error('Directions request failed due to ' + status);
                    }

                    pickupButtonsContainer.appendChild(button);
                });


            }

            button.addEventListener('click', function() {
                // ... (existing code)

                // Clear previous markers and routes
                clearMarkers();
                clearRoutes();
                clearInfoWindow();

                // ... (existing code)
            });


        }
    </script>
</body>


</html>