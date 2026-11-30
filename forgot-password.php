
<?php
// Start the session to manage the user's session data.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Variables used to display messages and the password reset link.
$message = "";
$reset_link = "";

// Check whether the form has been submitted using the POST method.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Retrieve the email address entered by the user.
    // trim() removes unnecessary spaces from the beginning and end.
    $email = trim($_POST["email"] ?? "");

    // Validate the email address to ensure it has a correct format.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Display an error message if the email address is invalid.
        $message = "Please enter a valid email address.";

    } else {

        // Check whether the email belongs to a registered student.
        $stmt = $conn->prepare(
            "SELECT email FROM STUDENT WHERE email = ?"
        );

        // Bind the entered email address to the SQL query.
        $stmt->bind_param("s", $email);

        // Execute the query.
        $stmt->execute();

        // Check whether a matching student account was found.
        $student = $stmt->get_result()->num_rows > 0;

        // Close the prepared statement after use.
        $stmt->close();

        // Check whether the email belongs to a registered course administrator.
        $stmt = $conn->prepare(
            "SELECT email FROM COURSE_ADMIN WHERE email = ?"
        );

        // Bind the entered email address to the SQL query.
        $stmt->bind_param("s", $email);

        // Execute the query.
        $stmt->execute();

        // Check whether a matching course administrator account was found.
        $course_admin = $stmt->get_result()->num_rows > 0;

        // Close the prepared statement after use.
        $stmt->close();

        // Continue if the email belongs to either a student or course administrator.
        if ($student || $course_admin) {

            // Generate a secure random token for the password reset process.
            $token = bin2hex(random_bytes(32));

            // Hash the token using SHA-256 before storing it in the database.
            // This prevents the original reset token from being stored directly.
            $token_hash = hash("sha256", $token);

            // Insert the email and hashed reset token into the PASSWORD_RESET table.
            // MySQL automatically sets the expiry time to 30 minutes after creation.
            $stmt = $conn->prepare(
                "INSERT INTO PASSWORD_RESET
                (email, reset_token, expires_at)
                VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
            );

            // Bind the email address and hashed token to the SQL statement.
            $stmt->bind_param(
                "ss",
                $email,
                $token_hash
            );

            // Execute the statement and check whether the reset request was saved.
            if ($stmt->execute()) {

                // Create the password reset link containing the original secure token.
                // urlencode() ensures the token is safely included in the URL.
                $reset_link = "http://localhost/forgotten-school-item-alert/reset-password.php?token=" . urlencode($token);

                // Inform the user that the reset request was created successfully.
                $message = "Your password reset request was created successfully.";

            } else {

                // Display an error if the reset request could not be saved.
                $message = "Unable to create the reset request. Please try again.";
            }

            // Close the prepared statement.
            $stmt->close();

        } else {

            // Display a general message when no matching account is found.
            // This avoids directly revealing whether an email is registered.
            $message = "If an account exists with that email, a reset request can be made.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding for the webpage. -->
    <meta charset="UTF-8">

    <!-- Make the page responsive on mobile devices. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Forgot Password | Forgotten School Item Alert System</title>

    <!-- Link the external stylesheet for the page design. -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- Main container holding the password recovery form. -->
<div class="container">

    <!-- Heading introducing the password recovery process. -->
    <h1>Forgot Password?</h1>

    <!-- Instructions explaining what the user should enter. -->
    <p>Enter your registered email address to request a password reset.</p>

    <!-- Display a feedback message if one has been generated. -->
    <?php if (!empty($message)): ?>

        <p>
            <?php
            // Escape the message before displaying it to prevent HTML injection.
            echo htmlspecialchars($message);
            ?>
        </p>

    <?php endif; ?>

    <!-- Display the reset link only when a reset request has been created successfully. -->
    <?php if (!empty($reset_link)): ?>

        <p>
            <!-- Allow the user to open the password reset page. -->
            <a href="<?php echo htmlspecialchars($reset_link); ?>">
                Continue to Reset Password
            </a>
        </p>

        <!-- Inform the user that the reset link is valid for 30 minutes. -->
        <p>Your reset link expires after 30 minutes.</p>

    <?php endif; ?>

    <!-- Form used to submit the email address for password recovery. -->
    <form method="POST" action="forgot-password.php">

        <!-- Label describing the email input field. -->
        <label for="email">Email Address:</label>

        <!-- Input field where the user enters their registered email address. -->
        <input
            type="email"
            id="email"
            name="email"
            required
        >

        <br><br>

        <!-- Button used to submit the password reset request. -->
        <button type="submit">
            Request Password Reset
        </button>

    </form>

    <!-- Link allowing the user to return to the login page. -->
    <p>
        <a href="login.php">Back to Login</a>
    </p>

</div>

</body>
</html>
