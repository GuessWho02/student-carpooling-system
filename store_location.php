<?php
session_start();

if (isset($_POST['display_name'])) {
    $_SESSION['current_location_display_name'] = $_POST['display_name'];
    echo json_encode(array('message' => 'Display name stored in session.'));
} else {
    echo json_encode(array('error' => 'Display name is required.'));
}
?>
