
<?php

// Enable stronger session security before starting the session.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

// Configure the session cookie to improve session security.
session_set_cookie_params([
    'lifetime' => 0, // Cookie expires when the browser session ends.
    'path' => '/', // Make the cookie available throughout the website.
    'domain' => '', // Use the current website domain.
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true, // Prevent JavaScript from accessing the cookie.
    'samesite' => 'Lax' // Help protect against cross-site request forgery.
]);

// Start the user's session.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Variable used to store login error messages.
$error = "";

// Generate a CSRF token if one does not already exist.
// This token helps protect the login form from forged submissions.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check whether the login form has been submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Retrieve the CSRF token submitted with the login form.
    $submitted_token = $_POST['csrf_token'] ?? '';

    // Compare the submitted token with the session token.
    if (
        !is_string($submitted_token) ||
        !hash_equals($_SESSION['csrf_token'], $submitted_token)
    ) {
        // Display an error if the token is invalid.
        $error = "Invalid form submission. Please try again.";

    } else {

        // Retrieve and clean the submitted login information.
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "";

        // Validate the email, password and selected account type.
        if (
            !is_string($email) ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !is_string($password) ||
            !in_array($role, ['student', 'admin', 'course_admin'], true)
        ) {
            $error = "Incorrect email, password or account type.";

        } else {

            // Variable that will store the matching account details.
            $user = null;

            // STUDENT AND ADMINISTRATOR LOGIN
            // Students and administrators are stored in the STUDENT table.
            if ($role === "student" || $role === "admin") {

                // Prepare a query to find an account using its email and role.
                $stmt = $conn->prepare(
                    "SELECT student_id, full_name, email, password_hash, role
                     FROM STUDENT
                     WHERE email = ? AND role = ?"
                );

                if ($stmt) {

                    // Bind the email and role to the prepared SQL statement.
                    $stmt->bind_param("ss", $email, $role);

                    // Execute the database query.
                    $stmt->execute();

                    // Retrieve the query results.
                    $result = $stmt->get_result();

                    // Check whether exactly one matching account exists.
                    if ($result->num_rows === 1) {
                        $user = $result->fetch_assoc();
                    }

                    // Close the prepared statement.
                    $stmt->close();
                }

            // COURSE ADMIN LOGIN
            // Course administrators are stored in a separate table.
            } elseif ($role === "course_admin") {

                // Prepare a query to find the course administrator.
                $stmt = $conn->prepare(
                    "SELECT course_admin_id, full_name, email, password_hash
                     FROM COURSE_ADMIN
                     WHERE email = ?"
                );

                if ($stmt) {

                    // Bind the submitted email to the SQL statement.
                    $stmt->bind_param("s", $email);

                    // Execute the database query.
                    $stmt->execute();

                    // Retrieve the matching account information.
                    $result = $stmt->get_result();

                    // Store the account details if exactly one match is found.
                    if ($result->num_rows === 1) {
                        $user = $result->fetch_assoc();
                    }

                    // Close the prepared statement.
                    $stmt->close();
                }
            }

            // Verify the submitted password against the stored password hash.
            if (
                $user &&
                password_verify($password, $user["password_hash"])
            ) {

                // Generate a new session ID after successful authentication.
                // This helps prevent session fixation attacks.
                session_regenerate_id(true);

                // Remove previous account information from the session.
                unset(
                    $_SESSION['student_id'],
                    $_SESSION['course_admin_id'],
                    $_SESSION['full_name'],
                    $_SESSION['email'],
                    $_SESSION['role']
                );

                // Store login information for students and administrators.
                if ($role === "student" || $role === "admin") {

                    $_SESSION["student_id"] = $user["student_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = $user["role"];

                    // Redirect administrators to their dashboard.
                    if ($role === "admin") {
                        header("Location: admin-dashboard.php");

                    // Redirect students to their dashboard.
                    } else {
                        header("Location: student-dashboard.php");
                    }

                    // Stop executing the script after redirecting.
                    exit();

                // Store login information for course administrators.
                } elseif ($role === "course_admin") {

                    $_SESSION["course_admin_id"] = $user["course_admin_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["email"] = $user["email"];
                    $_SESSION["role"] = "course_admin";

                    // Redirect course administrators to their dashboard.
                    header("Location: course-admin-dashboard.php");

                    // Stop executing the script after redirecting.
                    exit();
                }
            }

            // Display a general error if the account or password is incorrect.
            // This avoids revealing whether an email address exists.
            $error = "Incorrect email, password or account type.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Set the character encoding and responsive page settings. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the title displayed in the browser tab. -->
    <title>Login - Forgotten School Item Alert System</title>

    <!-- Load the external stylesheet for the login page. -->
    <link rel="stylesheet" href="css/style.css">

</head>

<body>

    <!-- Main container holding the login form and related links. -->
    <div class="container">

        <!-- Page heading and welcome message. -->
        <h1>Login</h1>

        <p>Welcome to the Forgotten School Item Alert System.</p>

        <!-- Display an error message if login validation fails. -->
        <?php if (!empty($error)): ?>
            <p style="color: red;">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <!-- Login form sends the submitted information to login.php. -->
        <form method="POST" action="login.php">

            <!-- Hidden CSRF token used to verify genuine form submissions. -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
            >

            <!-- Account type selection. -->
            <label for="role">Account Type:</label>

            <select name="role" id="role" required>
                <option value="student">Student</option>
                <option value="course_admin">Course Admin</option>
                <option value="admin">Administrator</option>
            </select>

            <br><br>

            <!-- Input field for the user's registered email address. -->
            <label for="email">Email Address:</label>

            <input
                type="email"
                id="email"
                name="email"
                required
            >

            <br><br>

            <!-- Password input field. -->
            <label for="password">Password:</label>

            <input
                type="password"
                id="password"
                name="password"
                required
            >

            <br>

            <!-- Checkbox that allows the user to view or hide their password. -->
            <label>
                <input
                    type="checkbox"
                    id="showPassword"
                    onclick="togglePassword()"
                >
                Show Password
            </label>

            <br><br>

            <!-- Submit button that sends the login details for verification. -->
            <button type="submit">Login</button>

        </form>

        <!-- Link to the password recovery page. -->
        <p>
            <a href="forgot-password.php">Forgot Password?</a>
        </p>

        <!-- Link for new users who need to create an account. -->
        <p>
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>

        <!-- Link that takes the visitor back to the homepage. -->
        <p>
            <a href="index.php">Back to Home</a>
        </p>

    </div>

    <script>

        // Function that switches the password field between hidden and visible.
        function togglePassword() {

            // Get the password input element using its ID.
            const passwordField = document.getElementById("password");

            // If the password is hidden, change its type to text.
            if (passwordField.type === "password") {
                passwordField.type = "text";

            // Otherwise, hide the password again.
            } else {
                passwordField.type = "password";
            }
        }

    </script>

</body>
</html>