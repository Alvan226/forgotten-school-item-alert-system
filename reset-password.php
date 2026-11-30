```php
<?php
// Start the session to access session-related information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Variables used to manage messages and password reset information.
$message = "";
$valid_token = false;
$reset = null;

// Retrieve the reset token from either the URL (GET) or submitted form (POST).
$token = $_GET["token"] ?? $_POST["token"] ?? "";

// Check whether a reset token was provided.
if (!empty($token)) {

    // Hash the original token using SHA-256.
    // The hashed token is compared with the value stored in the database.
    $token_hash = hash("sha256", $token);

    // Search for a matching password reset request.
    // The token must not have expired and must not have been used before.
    $stmt = $conn->prepare(
        "SELECT reset_id, email
         FROM PASSWORD_RESET
         WHERE reset_token = ?
         AND expires_at > NOW()
         AND used = FALSE
         LIMIT 1"
    );

    // Bind the hashed token to the SQL query.
    $stmt->bind_param("s", $token_hash);

    // Execute the query.
    $stmt->execute();

    // Retrieve the matching reset request.
    $result = $stmt->get_result();

    // Check whether exactly one valid reset request was found.
    if ($result->num_rows === 1) {

        // Store the reset request details, including its email and reset ID.
        $reset = $result->fetch_assoc();

        // Mark the token as valid so the password reset form can be displayed.
        $valid_token = true;
    }

    // Close the prepared statement.
    $stmt->close();
}

// Check whether the password reset form has been submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Reject the request if the reset token is invalid, expired or already used.
    if (!$valid_token) {

        $message = "This reset link is invalid or expired.";

    } else {

        // Retrieve the new password and its confirmation from the form.
        $password = $_POST["password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        // Check whether the new password contains at least 8 characters.
        if (strlen($password) < 8) {

            $message = "Password must contain at least 8 characters.";

        // Check whether both password entries match.
        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match.";

        } else {

            // Hash the new password before saving it in the database.
            // PASSWORD_DEFAULT uses PHP's recommended password hashing algorithm.
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Retrieve the email address associated with the valid reset request.
            $email = $reset["email"];

            // Update the password for the matching student account.
            $stmt = $conn->prepare(
                "UPDATE STUDENT SET password_hash = ? WHERE email = ?"
            );

            // Bind the new password hash and email address to the query.
            $stmt->bind_param("ss", $password_hash, $email);

            // Execute the student password update.
            $stmt->execute();

            // Record the number of student records updated.
            $student_updated = $stmt->affected_rows;

            // Close the prepared statement.
            $stmt->close();

            // Update the password for the matching course administrator account.
            $stmt = $conn->prepare(
                "UPDATE COURSE_ADMIN SET password_hash = ? WHERE email = ?"
            );

            // Bind the new password hash and email address to the query.
            $stmt->bind_param("ss", $password_hash, $email);

            // Execute the course administrator password update.
            $stmt->execute();

            // Record the number of administrator records updated.
            $admin_updated = $stmt->affected_rows;

            // Close the prepared statement.
            $stmt->close();

            // Check whether either account's password was successfully updated.
            if ($student_updated > 0 || $admin_updated > 0) {

                // Mark the reset request as used so the same token cannot be reused.
                $stmt = $conn->prepare(
                    "UPDATE PASSWORD_RESET
                     SET used = TRUE
                     WHERE reset_id = ?"
                );

                // Bind the reset request ID to the SQL query.
                $stmt->bind_param("i", $reset["reset_id"]);

                // Execute the update.
                $stmt->execute();

                // Close the prepared statement.
                $stmt->close();

                // Inform the user that the password has been changed successfully.
                $message = "Password changed successfully! You can now log in.";

                // Mark the token as invalid to prevent further use on this page.
                $valid_token = false;

            } else {

                // Display an error if neither account's password was updated.
                $message = "Unable to update password. Please request another reset link.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Set the character encoding for the webpage. -->
    <meta charset="UTF-8">

    <!-- Make the page responsive on different screen sizes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title. -->
    <title>Reset Password</title>

    <!-- Link the external stylesheet for the page design. -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<!-- Main container holding the password reset form and messages. -->
<div class="container">

    <!-- Heading introducing the password reset process. -->
    <h1>Reset Password</h1>

    <!-- Display a feedback message when one is available. -->
    <?php if ($message !== "") { ?>

        <!-- Escape the message before displaying it to prevent HTML injection. -->
        <p><?php echo htmlspecialchars($message); ?></p>

    <?php } ?>

    <!-- Display the password reset form only when the token is valid. -->
    <?php if ($valid_token) { ?>

        <p>Enter your new password below.</p>

        <!-- Form used to submit the new password. -->
        <form method="POST" action="reset-password.php">

            <!-- Hidden field carries the reset token when the form is submitted. -->
            <input
                type="hidden"
                name="token"
                value="<?php echo htmlspecialchars($token); ?>"
            >

            <!-- Label for the new password input. -->
            <label for="password">New Password:</label>

            <!-- Input where the user enters their new password. -->
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                required
            >

            <br><br>

            <!-- Label for the password confirmation input. -->
            <label for="confirm_password">Confirm New Password:</label>

            <!-- Input where the user confirms their new password. -->
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                required
            >

            <br><br>

            <!-- Checkbox that allows the user to show or hide both passwords. -->
            <label>
                <input type="checkbox" onclick="togglePasswords()">
                Show Passwords
            </label>

            <br><br>

            <!-- Button used to submit the new password. -->
            <button type="submit">Change Password</button>

        </form>

    <!-- Display an error message and recovery link when no valid token is available. -->
    <?php } elseif (!$valid_token && empty($message)) { ?>

        <p>This reset link is invalid, expired or already used.</p>

        <!-- Allow the user to request a new password reset link. -->
        <p>
            <a href="forgot-password.php">Request another reset link</a>
        </p>

    <?php } ?>

    <!-- Link allowing the user to return to the login page. -->
    <p><a href="login.php">Back to Login</a></p>

</div>

<!-- JavaScript used to show or hide the password fields. -->
<script>

// Function that changes both password fields between hidden and visible text.
function togglePasswords() {

    // Get the new password input element.
    const password = document.getElementById("password");

    // Get the password confirmation input element.
    const confirmPassword = document.getElementById("confirm_password");

    // Check the current input type and determine the new type.
    // If hidden, change to text; if visible, change back to password.
    const newType = password.type === "password" ? "text" : "password";

    // Apply the selected input type to the new password field.
    password.type = newType;

    // Apply the same input type to the confirmation field.
    confirmPassword.type = newType;
}

</script>

</body>
</html>
