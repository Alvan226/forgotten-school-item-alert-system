
<?php

// Apply the same session security settings used in login.php.

// Enable strict session mode to help prevent session fixation attacks.
ini_set('session.use_strict_mode', '1');

// Ensure that session IDs are passed through cookies only.
ini_set('session.use_only_cookies', '1');

// Configure the session cookie settings.
session_set_cookie_params([
    'lifetime' => 0, // Cookie expires when the browser session ends.
    'path' => '/', // Make the cookie available throughout the website.
    'domain' => '', // Use the current domain.
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', // Use HTTPS when available.
    'httponly' => true, // Prevent JavaScript from accessing the session cookie.
    'samesite' => 'Lax' // Help protect against certain cross-site request attacks.
]);

// Start the session so its data can be accessed and cleared.
session_start();

// Clear all session variables belonging to the logged-in user.
$_SESSION = [];

// Check whether PHP is using cookies to manage sessions.
if (ini_get('session.use_cookies')) {

    // Retrieve the current session cookie settings.
    $params = session_get_cookie_params();

    // Delete the session cookie from the user's browser.
    // Setting its expiry time to the past makes the browser remove it.
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite']
    ]);
}

// Destroy the current session on the server.
session_destroy();

// Redirect the user to the login page after logging out.
header("Location: login.php");

// Stop executing the remaining PHP code.
exit();

?>
