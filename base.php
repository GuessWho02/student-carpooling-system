<?php

// Functions -------------------------------------------------------------------

function is_get() {
    return $_SERVER['REQUEST_METHOD'] == 'GET';
}

function is_post() {
    return $_SERVER['REQUEST_METHOD'] == 'POST';
}

function get($key, $value = null) {
    return $_GET[$key] ?? $value;
}

function post($key, $value = null) {
    return $_POST[$key] ?? $value;
}

function req($key, $value = null) {
    return $_REQUEST[$key] ?? $value;
}

function redirect($url = null) {
    $url ??= $_SERVER['REQUEST_URI'];
    header("Location: $url");
    exit();
}

// HTML Helpers ----------------------------------------------------------------

function 
text($key, $attributes = '') {
    $value = $GLOBALS[$key] ?? '';
    // Sanitize the key to remove square brackets
    $sanitizedKey = str_replace(['[', ']'], '', $key);
    echo "<input type='text' name='$sanitizedKey' value='$value' $attributes>";
}


function select($key, $items, $attributes = '') {
    $value = $GLOBALS[$key] ?? '';
    echo "<select name='$key' $attributes>";
    echo "<option value=''>- Select One -</option>";
    foreach ($items as $id => $text) {
        $state = $id == $value ? 'selected' : '';
        echo "<option value='$id' $state>$text</option>";
    }
    echo "</select>";
}

function radios($key, $items, $attributes = '') {
    $value = $GLOBALS[$key] ?? '';
    echo "<div>";
    foreach ($items as $id => $text) {
        $state = $id == $value ? 'checked' : '';
        echo "<label><input type='radio' name='$key' value='$id' $state $attributes>$text</label>";
    }
    echo "</div>";
}

// Errors ----------------------------------------------------------------------

$err = [];

function err($key) {
    global $err;
    if ($err[$key] ?? false) {
        return "<span class='err'>$key $err[$key]</span>";
    } else {
        return ""; // Return an empty string when there are no errors
    }
}

// Temporary Data --------------------------------------------------------------

session_start();

function temp($key, $value = null) {
    if ($value) {
        $_SESSION["temp-$key"] = $value;
    }
    else {
        $value = $_SESSION["temp-$key"] ?? null;
        unset($_SESSION["temp-$key"]);
        return $value;
    }
}

// Initializations -------------------------------------------------------------

try {
    // Create a PDO connection to the carpooling database
    $db = new PDO('mysql:host=localhost;dbname=fyp', 'root', '', [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    ]);

    // Set the PDO error mode to exception
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // If an exception occurs, display an error message
    echo "Error: " . $e->getMessage();
}

 date_default_timezone_set('Asia/Kuala_Lumpur');

// // Function to display user information at the top right corner
// function displayUserInfo()
// {
//     if (isset($_SESSION['user_id'])) {
//         echo '<div style="position: fixed; top: 10px; right: 10px; background-color: #f9f9f9; padding: 10px; border: 1px solid #ddd;">';
//         echo 'Logged in as User ID: ' . $_SESSION['user_id'];
//         // You can also display other user information here, like name, role, etc.
//         echo '</div>';
//     }
// }

date_default_timezone_set('Asia/Kuala_Lumpur');
function calculateFare($pickupLocation, $selectedLocation, $apiKey, $baseFare, $farePerKm)
{
    
    $distance = getDistance($pickupLocation, $selectedLocation, $apiKey);

    // Calculate total distance
    $distanceInKm = 0;
    if ($distance !== false) {
        $distanceInKm = round($distance / 1000, 2);
    }

    // Calculate total fare
    $totalFare = $baseFare + ($distanceInKm * $farePerKm);
    // Round total fare
    $totalFare = round($totalFare, 2);

    // Return an array containing total fare and distance
    return array('totalFare' => $totalFare, 'distanceInKm' => $distanceInKm);
}

function getDistance($origin, $destination, $apiKey)
{
    $url = "https://maps.googleapis.com/maps/api/distancematrix/json?origins=" . urlencode($origin) . "&destinations=" . urlencode($destination) . "&key=" . $apiKey;

    $response = file_get_contents($url);
    $data = json_decode($response, true);

    if ($data['status'] == 'OK') {
        return $distance = $data['rows'][0]['elements'][0]['distance']['value']; // Distance in meters
    } else {
        return false;
    }
}

?>
<script>
    function goBack() {
        window.history.back();
    }
</script>