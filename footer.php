<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>

  <style>
    /* CSS styles */
    * {
      font-family: sans-serif;
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html {
      background-color: #ebebeb;
    }

    nav {
      display: flex;
      justify-content: space-around;
      background-color: #333;
      padding: 4%;
      position: fixed;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 100%;
    }



    /* Padding for home page */
    nav.home-padding {
      padding: 10px;
    }

    /* Padding for booking page */
    nav.booking-padding {
      padding: 10px;
    }

    /* Padding for e-wallet page */
    nav.ewallet-padding {
      padding: 15px;
    }

    /* Padding for profile page */
    nav.profile-padding {
      padding: 20px;
    }

    .nav-item {
      display: flex;
      align-items: center;
      text-decoration: none;
      color: white;
      font-size: 14px;
      padding: 8px 12px;
      border-radius: 50px;
      background-color: rgba(255, 255, 255, 0);
      transition: background-color 0.2s;
    }

    .nav-item span {
      margin-left: 8px;
      transition: width 0.2s;
      width: 0;
      overflow: hidden;
    }

    .nav-item.active,
    .nav-item:focus {
      background-color: rgba(255, 255, 255, 0.2);
    }

    .nav-item.active span,
    .nav-item:focus span {
      width: auto;
    }

    *:focus {
      outline: none;
      border: none;
    }
  </style>
</head>

<body>
  <footer>
    <nav>
      <a class="nav-item" href="/passenger/passenger_view.php">
        <i data-feather="home"></i><span>Home</span>
      </a>

      <a class="nav-item" href="trackStatus.php">
        <i data-feather="activity"></i><span>Booking</span>
      </a>

      <a class="nav-item" href="passengerEwallet.php">
        <i data-feather="message-square"></i><span>E-wallet</span>
      </a>

      <a class="nav-item" href="../logout.php">
        <i data-feather="settings"></i><span>Logout</span>
      </a>
    </nav>
  </footer>

  <script>
    // JavaScript code
    // Replace icons with Feather icons
    feather.replace();

    // Get the current page URL
    var currentPageUrl = window.location.href;

    // Select the navigation item corresponding to the current page
    var navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(function(item) {
      if (item.href === currentPageUrl) {
        item.classList.add('active');
      }
    });
  </script>
</body>

</html>