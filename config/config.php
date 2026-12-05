<?php
// Application configuration. Change these values to match your local MySQL setup.
define('APP_NAME', 'PSU Asingan Alumni Tracking System');
define('BASE_URL', '/alumni-tracking-system'); // Change if your folder name or URL path is different.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'alumni_tracking');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5 MB
date_default_timezone_set('Asia/Manila');

// Social sign-in credentials: create OAuth apps and paste the credentials here.
define('GOOGLE_CLIENT_ID', 'YOUR_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET');
define('FACEBOOK_APP_ID', 'YOUR_FACEBOOK_APP_ID');
define('FACEBOOK_APP_SECRET', 'YOUR_FACEBOOK_APP_SECRET');
define('FACEBOOK_GRAPH_VERSION', 'v27.0');

// Public URL used in verification emails. Update this when deploying online.
define('APP_URL', 'http://localhost/alumni-tracking-system');

// Gmail SMTP settings. Use a Google App Password, NOT your normal Gmail password.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'YOUR_GMAIL_ADDRESS@gmail.com');
define('SMTP_PASS', 'YOUR_16_CHARACTER_GOOGLE_APP_PASSWORD');
define('SMTP_FROM_EMAIL', 'YOUR_GMAIL_ADDRESS@gmail.com');
define('SMTP_FROM_NAME', 'PSU Asingan Alumni System');
