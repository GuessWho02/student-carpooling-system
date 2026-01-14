<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-time Address Update</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom, #1080A7 30%, #D9D9D9 30%, #D9D9D9 100%);
            overflow: hidden;
            /* Hide scrollbar */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #container {
            background-color: #fff;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 300px;
            width: 90%;
            height: auto;
            margin: 0 auto;
            /* Center the container */
            text-align: center;
        }

        #locationInput {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
            outline: none;
        }

        #map {
            height: 150px;
            width: 100%;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        #currentLocationDisplay {
            font-size: 16px;
            color: #333;
            margin-top: 10px;
            display: none;
            /* Initially hidden */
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
    <?php
    include '../_backArrow.php';
    include '../base.php';
    // Clear pickupLocation session variable
    unset($_SESSION['pickupLocation']);

    // Process form submission
    // Process form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Check if locationInput is not empty and contains only letters, numbers, and spaces
        if (!empty($_POST['locationInput'])) {
            $_SESSION['pickupLocation'] = $_POST['locationInput'];
        } elseif (isset($_POST['selectedLocation'])) {
            $_SESSION['pickupLocation'] = $_POST['selectedLocation'];
        } else {
            // Handle validation error (if needed)
            echo "Please enter a valid location.";
            // Optionally, you can redirect back to the form page with an error message
            // header('Location: form_page.php?error=Please enter a valid location');
            exit();
        }

        header('Location: destination.php');
        exit();
    }



    ?>

    <!-- Container for the User Input Section -->
    <div id="container">
        <form id="locationForm" method="post" action="" required>
            <label for="useInputLocation">
                <input type="checkbox" id="useInputLocation" name="useInputLocation" onclick="toggleInput(this)"> Use Input Location <br>
            </label><br><input type="text" id="locationInput" name="locationInput" placeholder="Enter location" required><br><br>
            <div id="locationDisplay" style="display: none;"></div>
            <div id="map"></div><br>


            <label for="useCurrentLocation">
                <input type="checkbox" id="useCurrentLocation" name="useCurrentLocation" onclick="toggleInput(this)"> Use Current Location
                <div id="currentLocationDisplay"></div><br>
            </label><br>

            <input type="hidden" id="hiddenLocationInput" name="selectedLocation">

            <button type="button" id="proceedButton" onclick="saveLocation()">Proceed</button>

        </form>
    </div>

    <!-- Include jQuery for AJAX (optional, if you need it for other parts of your code) -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script>
        // Remove the call to saveLocation() from updateInputState()


        $(document).ready(function() {
            // Set default state for checkboxes
            $('#useInputLocation').prop('checked', true);
            $('#useCurrentLocation').prop('checked', false);
            updateInputState(); // Call the function to set the initial state
        });

        function toggleInput(clickedCheckbox) {
            var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(function(checkbox) {
                if (checkbox !== clickedCheckbox) {
                    checkbox.checked = false;
                }
            });

            updateInputState();
        }

        function updateInputState() {
            var useInputLocation = $('#useInputLocation').prop('checked');
            var useCurrentLocation = $('#useCurrentLocation').prop('checked');

            if (useInputLocation) {
                $('#locationInput').show();
                $('#map').show();
                $('#currentLocationDisplay').hide();
            } else if (useCurrentLocation) {
                $('#locationInput').hide();
                $('#map').hide();
                $('#currentLocationDisplay').show();
                initMap(); // Initialize the map
                updateAddress(); // Update current location

            } else {
                $('#locationInput').hide();
                $('#map').hide();
                $('#currentLocationDisplay').hide();
            }
        }


        function updateAddress() {
            var useCurrentLocation = $('#useCurrentLocation').prop('checked');

            if (useCurrentLocation && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        var latitude = position.coords.latitude;
                        var longitude = position.coords.longitude;

                        $.ajax({
                            url: `https://us1.locationiq.com/v1/reverse.php?key=pk.a1832e89fb4099cc91cfbc0d3b356a5d&lat=${latitude}&lon=${longitude}&format=json`,
                            type: 'GET',
                            dataType: 'json',
                            success: function(data) {
                                if (data.display_name) {
                                    $('#currentLocationDisplay').text(`Current Location: ${data.display_name}`).show();
                                    // Set the hidden input value with the current location
                                    $('#hiddenLocationInput').val(data.display_name);
                                } else {
                                    $('#currentLocationDisplay').text('Current Location not found').show();
                                    // Clear the hidden input value if current location not found
                                    $('#hiddenLocationInput').val('');
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error(`Error fetching current address: ${status} - ${error}`);
                                $('#currentLocationDisplay').text(`Error fetching current address: ${status}`).show();
                                // Clear the hidden input value on error
                                $('#hiddenLocationInput').val('');
                            }
                        });
                    },
                    function(error) {
                        console.error(`Geolocation error: ${error.message}`);
                        $('#currentLocationDisplay').text(`Geolocation error: ${error.message}`).show();
                        // Clear the hidden input value on error
                        $('#hiddenLocationInput').val('');
                    }
                );
            } else {
                $('#currentLocationDisplay').hide();
                // Clear the hidden input value if geolocation is not supported
                $('#hiddenLocationInput').val('');
            }
        }

        function saveLocation() {
            var selectedLocation = $('#hiddenLocationInput').val();
            var useCurrentLocation = $('#useCurrentLocation').prop('checked');

            if ($('#useInputLocation').prop('checked')) {
                var locationInput = $('#locationInput').val().trim();
                if (locationInput === '') {
                    alert('Location input cannot be empty.');
                } else {
                    // Geocode the location input to get its coordinates
                    var geocoder = new google.maps.Geocoder();
                    geocoder.geocode({
                        address: locationInput
                    }, function(results, status) {
                        if (status === 'OK') {
                            var location = results[0].geometry.location;
                            // Check distance
                            checkDistance(location);
                        } else {
                            console.error('Geocode failed:', status);
                            alert('Geocoding failed. Please try again.');
                        }
                    });
                }
            } else if (useCurrentLocation || $('#useInputLocation').prop('checked')) {
                // Check distance
                document.getElementById("locationForm").submit();
            } else {
                alert("Please select a location.");
            }
        }

        function saveToSession(key, value) {
            console.log("Saving to session:", key, value);
            // Implement session saving logic here
            // For example:
            // $.post('save_session.php', {key: key, value: value}, function(response) {
            //     console.log(response);
            // });
        }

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
                document.getElementById("locationInput"), {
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
                document.getElementById("locationInput").value = place.formatted_address;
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
                            document.getElementById("locationInput").value = formattedAddress;
                        } else {
                            window.alert("No address found for this location.");
                        }
                    } else {
                        window.alert("Geocoder failed due to: " + status);
                    }
                });
            });
        }

        function checkDistance(location) {
            var origin = new google.maps.LatLng(location.lat(), location.lng());
            var destination = new google.maps.LatLng(3.2034, 101.7193); // Coordinates of Bangunan Tan Sri Khaw Kai Boh, Setapak

            var service = new google.maps.DistanceMatrixService();
            service.getDistanceMatrix({
                origins: [origin],
                destinations: [destination],
                travelMode: 'DRIVING',
                unitSystem: google.maps.UnitSystem.METRIC,
                avoidHighways: false,
                avoidTolls: false
            }, function(response, status) {
                if (status == 'OK') {
                    var distance = response.rows[0].elements[0].distance.value; // Distance in meters
                    var distanceInKm = distance / 1000; // Convert meters to kilometers
                    if (distanceInKm <= 15) {
                        // Proceed with form submission
                        document.getElementById("locationForm").submit();
                    } else {
                        // Show error message
                        alert('Pickup location must be within 15km of the specified location in Setapak.');
                    }
                } else {
                    console.error('Error:', status);
                    alert('Error occurred while checking distance. Please try again.');
                }
            });
        }
    </script>
    <!-- Load the Google Maps JavaScript API with the places library -->
    <script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o&libraries=places&callback=initMap">
    </script>
</body>

</html>