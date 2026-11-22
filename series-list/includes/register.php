<?php
//user accounts: registration with username + password only (no email), auto-login after sign up,
//login redirect for regular users, cleanup of user's list on deletion

if (!defined('ABSPATH')) {
    exit;
}

//password fields on wp-login.php?action=register
add_action('register_form', function () {
    echo '<p><label for="sl_pass1">Password</label>';
    echo '<input type="password" name="sl_pass1" id="sl_pass1" class="input" autocomplete="new-password" required></p>';
    echo '<p><label for="sl_pass2">Repeat password</label>';
    echo '<input type="password" name="sl_pass2" id="sl_pass2" class="input" autocomplete="new-password" required></p>';
});

//hide email field and "confirmation will be emailed" note
add_action('login_head', function () {
    echo '<style>#registerform p:has(#user_email), #reg_passmail { display: none; }</style>';
});

//hidden email field must not be required, otherwise the browser blocks submit
add_action('login_footer', function () {
    echo '<script>var e = document.getElementById("user_email"); if (e) e.required = false;</script>';
});

function sl_reg_password() {
    return isset($_POST['sl_pass1']) ? (string) wp_unslash($_POST['sl_pass1']) : '';
}

add_filter('registration_errors', function ($errors) {
    $errors->remove('empty_email'); //email is optional
    $p1 = sl_reg_password();
    $p2 = isset($_POST['sl_pass2']) ? (string) wp_unslash($_POST['sl_pass2']) : '';
    //for faster registration
    if (strlen($p1) < 3) {
        $errors->add('sl_pass', '<strong>Error:</strong> Password must be at least 3 characters.');
    } elseif ($p1 !== $p2) {
        $errors->add('sl_pass', '<strong>Error:</strong> Passwords do not match.');
    }
    return $errors;
});

//no emails on sign up: set the chosen password and log the user in
remove_action('register_new_user', 'wp_send_new_user_notifications');

add_action('register_new_user', function ($user_id) {
    wp_set_password(sl_reg_password(), $user_id);
    delete_user_meta($user_id, 'default_password_nag');
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);
});

add_filter('registration_redirect', function () {
    return home_url('/');
});

//regular users go to the site after login, not to wp-admin; explicit redirect_to (e.g. back to a series page) is kept
add_filter('login_redirect', function ($redirect_to, $requested, $user) {
    if ($user instanceof WP_User && !user_can($user, 'edit_posts') && strpos($redirect_to, admin_url()) === 0) {
        return home_url('/');
    }
    return $redirect_to;
}, 10, 3);

//remove user's statuses / favorites / scores when the user is deleted
add_action('deleted_user', function ($user_id) {
    global $wpdb;
    $wpdb->delete(sl_table(), ['user_id' => (int) $user_id], ['%d']);
});
