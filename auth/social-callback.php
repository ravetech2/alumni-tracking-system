<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
function http_json(string $url, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status >= 400)
        throw new RuntimeException('Social sign-in request failed. ' . $err);
    $data = json_decode($body, true);
    if (!is_array($data))
        throw new RuntimeException('Invalid response from sign-in provider.');
    return $data;
}
try {
    $provider = $_SESSION['oauth_provider'] ?? '';
    $state = $_SESSION['oauth_state'] ?? '';
    unset($_SESSION['oauth_provider'], $_SESSION['oauth_state']);
    if (!$provider || !hash_equals($state, (string) ($_GET['state'] ?? '')))
        throw new RuntimeException('Sign-in verification failed. Please try again.');
    if (isset($_GET['error']))
        throw new RuntimeException('You cancelled or could not complete social sign-in.');
    $code = $_GET['code'] ?? '';
    if (!$code)
        throw new RuntimeException('The provider did not return an authorization code.');
    $callback = APP_URL . '/auth/social-callback.php';
    if ($provider === 'google') {
        $token = http_json('https://oauth2.googleapis.com/token', ['code' => $code, 'client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET, 'redirect_uri' => $callback, 'grant_type' => 'authorization_code']);
        if (empty($token['access_token']))
            throw new RuntimeException('Google did not return an access token.');
        $profile = http_json('https://www.googleapis.com/oauth2/v3/userinfo?' . http_build_query(['access_token' => $token['access_token']]));
        $pid = $profile['sub'] ?? '';
        $email = $profile['email'] ?? '';
        $verified = !empty($profile['email_verified']);
        $name = $profile['name'] ?? '';
        $first = $profile['given_name'] ?? '';
        $last = $profile['family_name'] ?? '';
        if (!$verified)
            throw new RuntimeException('Google did not confirm this email address.');
    } else {
        $token = http_json('https://graph.facebook.com/' . FACEBOOK_GRAPH_VERSION . '/oauth/access_token?' . http_build_query(['client_id' => FACEBOOK_APP_ID, 'client_secret' => FACEBOOK_APP_SECRET, 'redirect_uri' => $callback, 'code' => $code]));
        if (empty($token['access_token']))
            throw new RuntimeException('Facebook did not return an access token.');
        $profile = http_json('https://graph.facebook.com/' . FACEBOOK_GRAPH_VERSION . '/me?' . http_build_query(['fields' => 'id,name,first_name,last_name,email', 'access_token' => $token['access_token']]));
        $pid = $profile['id'] ?? '';
        $email = $profile['email'] ?? '';
        $name = $profile['name'] ?? '';
        $first = $profile['first_name'] ?? '';
        $last = $profile['last_name'] ?? '';
    }
    if (!$pid)
        throw new RuntimeException('Could not verify your social account.');
    $s = $db->prepare('SELECT a.alumni_id,a.first_name,a.last_name,a.account_status,aa.email_verified FROM alumni_social_accounts x JOIN alumni a ON a.alumni_id=x.alumni_id LEFT JOIN alumni_accounts aa ON aa.alumni_id=a.alumni_id WHERE x.provider=? AND x.provider_user_id=?');
    $s->bind_param('ss', $provider, $pid);
    $s->execute();
    $existing = $s->get_result()->fetch_assoc();
    if ($existing) {
        if ($existing['account_status'] !== 'Approved') {
            flash('Your social account is connected, but your alumni profile is still waiting for administrator approval.', 'error');
            redirect('auth/alumni-login.php');
        }
        if ($provider === 'facebook' && !(int) $existing['email_verified']) {
            flash('Please verify the email address linked to your Facebook registration before logging in.', 'error');
            redirect('auth/alumni-login.php');
        }
        session_regenerate_id(true);
        $_SESSION['alumni_id'] = $existing['alumni_id'];
        $_SESSION['alumni_name'] = $existing['first_name'] . ' ' . $existing['last_name'];
        redirect('user/dashboard.php');
    }
    $_SESSION['social_pending'] = ['provider' => $provider, 'provider_user_id' => $pid, 'email' => $email, 'name' => $name, 'first_name' => $first, 'last_name' => $last, 'email_verified' => ($provider === 'google' && $verified)];
    redirect('auth/complete-registration.php');
} catch (Throwable $e) {
    flash($e->getMessage(), 'error');
    redirect('auth/alumni-login.php');
}
