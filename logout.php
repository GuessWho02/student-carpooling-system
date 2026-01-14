<?php
include 'footer.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout Example</title>
</head>
<body>

    <script>
        // Function to confirm logout
        function confirmLogout() {
            var result = confirm("Are you sure you want to logout?");
            if (result) {
                // Proceed with logout (clear session)
                return true;
            } else {
                // Cancel logout, stay on the same page
                return false;
                
            }
        }

        // Automatically prompt for logout when the page loads
        window.onload = function() {
            if (confirmLogout()) {
                // User confirmed logout, submit the form
                document.forms["logoutForm"].submit();
            }
        };
    </script>

    <!-- Form to logout and clear session -->
    <form id="logoutForm" action="../cleanSession.php" method="post" style="display: none;">
        <!-- Hidden submit button to trigger the form submission -->
        <button type="submit"></button>
    </form>

</body>
</html>