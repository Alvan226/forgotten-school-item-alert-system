
<?php

// --------------------------------------------------
// DATABASE CONFIGURATION
// --------------------------------------------------

// Name or address of the computer hosting the database.
$host = "localhost";

// MySQL username used to access the database.
$username = "root";

// MySQL password.
// XAMPP commonly uses an empty password by default.
$password = "";

// Name of the database used by the system.
$database = "forgotten_school_item_alert";

// --------------------------------------------------
// DATABASE CONNECTION
// --------------------------------------------------

// Create a new MySQL database connection using the
// configuration details defined above.
$conn = new mysqli($host, $username, $password, $database);

// --------------------------------------------------
// CONNECTION ERROR HANDLING
// --------------------------------------------------

// Check whether the database connection was unsuccessful.
if ($conn->connect_error) {

    // Stop the script and display an error message
    // if the system cannot connect to the database.
    die("Database connection failed: " . $conn->connect_error);
}

?>
