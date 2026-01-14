<!-- booking_details.php -->
<?php
include 'passengerCurrentLocation.php';
include '../base.php';
include '../_backArrow.php';

// Check if the booking ID is provided in the URL
if (isset($_GET['bookingID'])) {
    $bookingID = $_GET['bookingID'];

    // Retrieve the passenger's current address from the session variable
    if (isset($_SESSION['Pcurrent_address'])) {
        // Retrieve the address from the session variable
        $PcurrentAddress = $_SESSION['Pcurrent_address'];
    } else {
        // Handle the case when the session variable is not set
        $PcurrentAddress = "Passenger's current address is not available.";
    }

    try {
        // Fetch the driver's current location from the bookings table using the provided booking ID
        $query = "SELECT driverCurrentAddress FROM bookings WHERE bookingID = :bookingID";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':bookingID', $bookingID);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            $driverCurrentLocation = $result['driverCurrentAddress'];
        } else {
            $driverCurrentLocation = "Driver's current location is not available.";
        }
    } catch (PDOException $e) {
        // If an exception occurs, display an error message
        echo "Error: " . $e->getMessage();
    }
} else {
    // Handle the case when the booking ID is not provided in the URL
    $PcurrentAddress = "Booking ID is not provided.";
    $driverCurrentLocation = "Driver's current location is not available.";
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Booking Details</title>
    <style>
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
    <div class="container">
        <h1>Driver Locations</h1>
        <!-- Create a div to hold the map -->
        <div id="map"></div>

        <h2 id="distance"></h2>
        <h2 id="duration"></h2>

    </div>
    <!-- Include the Google Maps API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o&callback=initMap" async defer></script>
    <script>
        // Declare map variable outside of any function
        var map;

        function initMap() {
            // Retrieve the current address and destination from PHP
            var currentAddress = '<?php echo $PcurrentAddress; ?>';
            var destination = '<?php echo $driverCurrentLocation ; ?>';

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
    </script>
</body>

</html>