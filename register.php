
<?php

// Start the session to allow the website to manage user session information.
session_start();

// Connect to the system database.
require_once 'includes/db.php';

// Variables used to store registration error and success messages.
$error = "";
$success = "";

// Check whether the registration form has been submitted.
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Retrieve the submitted registration details.
    // trim() removes unnecessary spaces from the beginning and end.
    $full_name = trim($_POST["fullname"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Check whether the password and confirmation password match.
    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";

    // Ensure that the password contains at least 8 characters.
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";

    } else {

        // Check whether the submitted email address is already registered.
        // A prepared statement is used to improve database query security.
        $check = $conn->prepare("SELECT student_id FROM STUDENT WHERE email = ?");

        // Bind the submitted email address to the SQL query.
        $check->bind_param("s", $email);

        // Execute the query.
        $check->execute();

        // Retrieve the matching database records.
        $result = $check->get_result();

        // If a matching email exists, prevent duplicate registration.
        if ($result->num_rows > 0) {
            $error = "This email is already registered.";

        } else {

            // Hash the password before storing it in the database.
            // This prevents the original password from being stored as plain text.
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Prepare an SQL statement to insert the new student account.
            $stmt = $conn->prepare(
                "INSERT INTO STUDENT (full_name, email, password_hash)
                 VALUES (?, ?, ?)"
            );

            // Bind the student's details to the SQL statement.
            $stmt->bind_param("sss", $full_name, $email, $password_hash);

            // Execute the registration query.
            if ($stmt->execute()) {

                // Display a success message if the account is created.
                $success = "Account created successfully! You can now log in.";

            } else {

                // Display an error message if account creation fails.
                $error = "Registration failed. Please try again.";
            }

            // Close the insertion statement.
            $stmt->close();
        }

        // Close the email checking statement.
        $check->close();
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
    <title>Registration | Forgotten School Item Alert System</title>

    <!-- Load the external CSS file for page styling. -->
    <link rel="stylesheet" href="css/style.css">

    <!-- Load the JavaScript file for additional website functionality. -->
    <script src="js/script.js" defer></script>

</head>

<body>

<!-- Website header containing the system name and navigation menu. -->
<header class="site-header">

    <!-- Website logo, name and tagline. -->
    <div class="brand">
        <span class="brand-icon">FS</span>
        <div>
            <strong>Forgotten School Item Alert System</strong>
            <small>Plan your day. Pack with confidence.</small>
        </div>
    </div>

    <!-- Main navigation links. -->
    <nav aria-label="Main navigation">
        <a href="index.php">Home</a>
        <a href="student-dashboard.php">Student</a>
        <a href="course-admin-dashboard.php">Course Admin</a>
        <a href="admin-dashboard.php">Administrator</a>
    </nav>

</header>

<!-- Main registration page content. -->
<main class="container">

    <!-- Heading section introducing the registration form. -->
    <section class="page-heading">
        <p class="eyebrow">Registration</p>
        <h1>Create a student account</h1>
        <p>Register to start managing your school items.</p>
    </section>

    <!-- Registration form sends the submitted details to register.php. -->
    <form class="card form-card" method="POST" action="register.php">

        <!-- Display an error message when registration fails. -->
        <?php if ($error != ""): ?>
            <p style="color:red;">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <!-- Display a success message when registration is completed. -->
        <?php if ($success != ""): ?>
            <p style="color:green;">
                <?php echo htmlspecialchars($success); ?>
            </p>
        <?php endif; ?>

        <!-- Input field for the student's full name. -->
        <label for="fullname">Full name</label>
        <input
            id="fullname"
            name="fullname"
            type="text"
            placeholder="Enter your full name"
            required
        >

        <!-- Input field for the student's email address. -->
        <label for="reg-email">Email address</label>
        <input
            id="reg-email"
            name="email"
            type="email"
            placeholder="name@example.com"
            required
        >

        <!-- Input field for creating a password. -->
        <label for="reg-password">Password</label>
        <input
            id="reg-password"
            name="password"
            type="password"
            placeholder="Create a password"
            required
        >

        <!-- Input field for confirming the password. -->
        <label for="confirm-password">Confirm password</label>
        <input
            id="confirm-password"
            name="confirm_password"
            type="password"
            placeholder="Repeat your password"
            required
        >

        <!-- Submit button used to create the student account. -->
        <button class="button" type="submit">Create account</button>

        <!-- Link for users who already have an account. -->
        <p class="muted">
            Already registered? <a href="login.php">Login</a>.
        </p>

    </form>

</main>

<!-- Website footer. -->
<footer class="site-footer">
    <p>Forgotten School Item Alert System · Student project</p>
</footer>

</body>
</html>
