<?php
require_once __DIR__ . '/../includes/functions.php';
$provider = $_GET['provider'] ?? '';
if (!in_array($provider, ['google', 'facebook'], true)) {
    http_response_code(400);
    exit('Unsupported sign-in provider.');
}
if ($provider === 'google' && (GOOGLE_CLIENT_ID === 'YOUR_GOOGLE_CLIENT_ID' || GOOGLE_CLIENT_SECRET === 'YOUR_GOOGLE_CLIENT_SECRET'))
    exit('Google sign-in is not configured yet. Add your Google Client ID and Secret in config/config.php.');
if ($provider === 'facebook' && (FACEBOOK_APP_ID === 'YOUR_FACEBOOK_APP_ID' || FACEBOOK_APP_SECRET === 'YOUR_FACEBOOK_APP_SECRET'))
    exit('Facebook sign-in is not configured yet. Add your Facebook App ID and Secret in config/config.php.');
$state = bin2hex(random_bytes(24));
$_SESSION['oauth_state'] = $state;
$_SESSION['oauth_provider'] = $provider;
$callback = APP_URL . '/auth/social-callback.php';
if ($provider === 'google') {
    $params = ['client_id' => GOOGLE_CLIENT_ID, 'redirect_uri' => $callback, 'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state, 'prompt' => 'select_account'];
    $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
} else {
    $params = ['client_id' => FACEBOOK_APP_ID, 'redirect_uri' => $callback, 'response_type' => 'code', 'scope' => 'email,public_profile', 'state' => $state];
    $url = 'https://www.facebook.com/' . FACEBOOK_GRAPH_VERSION . '/dialog/oauth?' . http_build_query($params);
}
header('Location: ' . $url);
exit;
