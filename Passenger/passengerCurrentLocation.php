<?php
// Start session to store the current address


// Check if latitude and longitude are received from the client-side
if (isset($_POST['latitude']) && isset($_POST['longitude'])) {
    // Retrieve latitude and longitude from the AJAX request
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    // Call the LocationIQ API to get the address
    $apiKey = 'pk.a1832e89fb4099cc91cfbc0d3b356a5d'; // Your LocationIQ API key
    $url = "https://us1.locationiq.com/v1/reverse.php?key=$apiKey&lat=$latitude&lon=$longitude&format=json";
    $response = file_get_contents($url);

    // Check if the response is successful
    if ($response !== false) {
        // Decode the JSON response
        $data = json_decode($response, true);

        // Check if the response contains the address
        if (isset($data['display_name'])) {
            $currentAddress = $data['display_name'];
            $_SESSION['Pcurrent_address'] = $currentAddress;
            
        } else {
            echo 'Address not found';
        }
    } else {
        echo 'Failed to fetch address';
    }
    exit(); // Stop further execution
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Current Address</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div id="currentAddressDisplay"></div>

    <script>
        // Function to get the current location and address
        function getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    var latitude = position.coords.latitude;
                    var longitude = position.coords.longitude;

                    // Send latitude and longitude to the server
                    $.ajax({
                        url: '<?php echo $_SERVER['PHP_SELF']; ?>', // Use the current PHP file as the endpoint
                        method: 'POST',
                        data: { latitude: latitude, longitude: longitude },
                        success: function(response) {
                            console.log('Current address:', response);
                            // Display the current address on the webpage
                            $('#currentAddressDisplay').html(response);
                        },
                        error: function(xhr, status, error) {
                            console.error('Error fetching current address:', error);
                        }
                    });
                }, function(error) {
                    console.error('Geolocation error:', error.message);
                });
            } else {
                console.error('Geolocation is not supported by this browser.');
            }
        }

        // Call the getCurrentLocation function when the page loads
        $(document).ready(function() {
            getCurrentLocation();
        });
    </script>
</body>
</html>
