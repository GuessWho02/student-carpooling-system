<?php
include "../base.php";

// Example usage
$pickupLocation = $_SESSION['pickupLocation'];
$selectedLocation = $_SESSION['selectedLocation'];
$apiKey = "AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o";
$baseFare = 3;
$farePerKm = 1.30;
$result = calculateFare($pickupLocation, $selectedLocation, $apiKey, $baseFare, $farePerKm);

// Access the total fare and distance
$totalFare = $result['totalFare'];
$distanceInKm = $result['distanceInKm'];
?>

<!DOCTYPE html>
<html>

<head>
    <title>Distance Calculation with Google Maps</title>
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

        #map {
            height: 400px;
            width: 100%;
        }

        .container {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #fff;
            padding: 50px;
            border-radius: 50px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 85%;
            height: auto;
            /* Adjust the width for smaller screens */

            /* Set a maximum width to maintain readability */

            overflow-y: auto;
            overflow-x: hidden;
            text-align: center;
        }


        .container p {
            text-align: left;
        }


        @media (max-width: 768px) {
            .container {
                width: 90%;
            }
        }

        @media (max-width: 576px) {
            .container {
                width: 95%;
            }
        }

        .heading {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .details {
            margin-bottom: 20px;
        }

        .details p {
            margin: 5px 0;
        }

        .details p span {
            font-weight: bold;
        }

        .total-fare {
            font-size: 20px;
            font-weight: bold;
            color: #007bff;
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
    <div class="back-button" onclick="goBack()">
        &#9664; Back
    </div>

    <div class="container">
        <br>
        <div class="heading">Trip Details</div><br>
        <div class="details">
            <div id="map"></div><br>
            <p><span>Pickup Location:</span> <br><?php echo $pickupLocation; ?></p><br>
            <p><span>Selected Location:</span> <br><?php echo $selectedLocation; ?></p><br>
            <p><span>Distance: </span><?php echo $distanceInKm; ?> KM</p><br>
            <p><span>Base Fare:</span> RM <?php echo $baseFare; ?></p><br>
            <p><span>Fare Per Kilometer:</span> RM <?php echo $farePerKm; ?></p><br>
        </div>
        <p class="total-fare" style="text-align: Center;">Total Fare: RM <?php echo $totalFare; ?></p>

    </div>
    <script>
        function initMap() {
            var pickupLocation = "<?php echo $pickupLocation; ?>";
            var selectedLocation = "<?php echo $selectedLocation; ?>";

            var map = new google.maps.Map(document.getElementById('map'), {
                zoom: 14,
                center: {
                    lat: 3.1951,
                    lng: 101.7119
                } // Kuala Lumpur's coordinates
            });

            var geocoder = new google.maps.Geocoder();

            geocoder.geocode({
                'address': pickupLocation
            }, function(results, status) {
                if (status === 'OK') {
                    var originMarker = new google.maps.Marker({
                        map: map,
                        position: results[0].geometry.location,
                        title: 'Pickup Location'
                    });
                } else {
                    alert('Geocode was not successful for the following reason: ' + status);
                }
            });

            geocoder.geocode({
                'address': selectedLocation
            }, function(results, status) {
                if (status === 'OK') {
                    var destinationMarker = new google.maps.Marker({
                        map: map,
                        position: results[0].geometry.location,
                        title: 'Selected Location'
                    });
                } else {
                    alert('Geocode was not successful for the following reason: ' + status);
                }
            });

            var directionsService = new google.maps.DirectionsService();
            var directionsRenderer = new google.maps.DirectionsRenderer();

            directionsRenderer.setMap(map);

            var request = {
                origin: pickupLocation,
                destination: selectedLocation,
                travelMode: 'DRIVING'
            };

            directionsService.route(request, function(result, status) {
                if (status == 'OK') {
                    directionsRenderer.setDirections(result);
                }
            });
        }
    </script>

    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo $apiKey; ?>&callback=initMap" async defer></script>
</body>

</html>