<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// enqueue css and js //
function custom_css_and_js()
{
    $uri = get_template_directory_uri() . '/assets/css/';

    wp_enqueue_style('main-style', get_stylesheet_directory_uri() . '/style.css', array());
    wp_enqueue_style('custom-style', $uri . '/custom.css', array());
    wp_enqueue_style('signup-style', $uri . '/signup.css', array());

    $jsuri = get_template_directory_uri() . '/assets/js/';

    wp_enqueue_script('customjs', $jsuri . '/custom.js', array());

    wp_enqueue_script(
        'google-recaptcha',
        'https://www.google.com/recaptcha/api.js',
        array(),
        null,
        true
    );


}
add_action('wp_enqueue_scripts', 'custom_css_and_js');

/**
 * Summary of my_own_mime_types svg file add 
 * @param mixed $mimes
 */
function my_own_mime_types($mimes)
{
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
}
add_filter('upload_mimes', 'my_own_mime_types');

/**
 * Summary of custom_menu_add
 * @return void
 */
function vardhaman_theme_setup()
{
    add_theme_support('menus');

    // Register specific menu locations
    register_nav_menus(array(
        'primary' => __('Primary Menu', ' vardhaman'),
        'footer_quick_links' => __('Footer Quick Links', ' vardhaman'),
        'footer_other_links' => __('Footer Other Links', ' vardhaman'),
    ));
}

add_action('after_setup_theme', 'vardhaman_theme_setup');

function vardhaman_footer_setup()
{
    // Footer menu
    register_nav_menus(array(
        'footer' => __('Footer Menu', 'vardhaman'),
    ));

    // Footer widget areas
    register_sidebar(array(
        'name' => __('Footer Column 1', 'vardhaman'),
        'id' => 'footer-1',
        'before_widget' => '<div class="widget">',
        'after_widget' => '</div>',
        'before_title' => '<h4>',
        'after_title' => '</h4>',
    ));
    register_sidebar(array(
        'name' => __('Footer Column 2', 'vardhaman'),
        'id' => 'footer-2',
        'before_widget' => '<div class="widget">',
        'after_widget' => '</div>',
        'before_title' => '<h4>',
        'after_title' => '</h4>',
    ));
    register_sidebar(array(
        'name' => __('Footer Column 3', 'vardhaman'),
        'id' => 'footer-3',
        'before_widget' => '<div class="widget">',
        'after_widget' => '</div>',
        'before_title' => '<h4>',
        'after_title' => '</h4>',
    ));
}
add_action('widgets_init', 'vardhaman_footer_setup');

/**
 * Summary of  vardhaman_add_woocommerce_support
 * ovverrice the woocommerce folder file
 * @return void
 */
function vardhaman_add_woocommerce_support()
{
    add_theme_support('woocommerce');
}
add_action('after_setup_theme', 'vardhaman_add_woocommerce_support');

add_action('pre_get_posts', function ($query) {

    $category_slug = isset($_GET['cat']) ? sanitize_text_field($_GET['cat']) : false;

    if ($category_slug) {
        $query->set('tax_query', array(
            array(
                'taxonomy' => 'product_cat',
                'field' => 'slug',
                'terms' => array($category_slug),
            ),
        ));
    }

});


add_filter('loop_shop_per_page', 'custom_products_per_page', 10);

function custom_products_per_page()
{
    return 8;
}

add_action('woocommerce_before_shop_loop', 'custom_auto_category_dropdown', 15);

function is_recaptcha_valid()
{
    if (empty($_POST['g-recaptcha-response'])) {
        return false;
    }

    $secret_key = '6Lf8WJQsAAAAABi2aEbjDkWu64he_OX2wrjJ2HHU';
    $response = wp_remote_post("https://www.google.com/recaptcha/api/siteverify", array(
        'body' => array(
            'secret' => $secret_key,
            'response' => sanitize_text_field($_POST['g-recaptcha-response']),
            'remoteip' => $_SERVER['REMOTE_ADDR']
        )
    ));

    $body = json_decode(wp_remote_retrieve_body($response));
    return (isset($body->success) && $body->success === true);
}

add_action('init', function () {

    // ---  SIGN IN LOGIC ---
    if (isset($_POST['signin'])) {
        if (is_recaptcha_valid() !== true) {
            wp_safe_redirect(add_query_arg('login_error', 'captcha_failed', wp_get_referer()));
            exit;
        }

        $login_input = sanitize_text_field($_POST['login']);
        $password = $_POST['password'];
        $remember = isset($_POST['remember']);

        // if (is_email($login_input)) {
        //     $user = get_user_by('email', $login_input);
        //     if ($user) {
        //         $login = $user->user_login;
        //     }
        // }

        $user = get_user_by(is_email($login_input) ? 'email' : 'login', $login_input);

        if (!$user) {
            wp_safe_redirect(add_query_arg('login_error', 'invalid_creds', wp_get_referer()));
            exit;
        }

        $login_result = wp_signon(array(
            'user_login' => $user->user_login,
            'user_password' => $password,
            'remember' => $remember
        ), false);

        if (is_wp_error($login_result)) {
            wp_safe_redirect(add_query_arg('login_error', 'invalid_creds', wp_get_referer()));
            exit;
        } else {
            wp_set_current_user($login_result->ID);
            wp_set_auth_cookie($login_result->ID, true);
             echo "<script>alert('User logged in successfully!');</script>";
            wp_safe_redirect(home_url());
            exit;
        }
    }

    // --- SIGN UP LOGIC ---
    if (isset($_POST['signup'])) {

        $fname = sanitize_text_field($_POST['first_name']);
        $lname = sanitize_text_field($_POST['last_name']);
        $username = sanitize_text_field($_POST['username']);
        $email = sanitize_email($_POST['email']);
        $password = $_POST['password']; // Don't sanitize passwords
        $confirm = $_POST['confirm_password'];
        $gender = isset($_POST['radiogroup1']) ? sanitize_text_field($_POST['radiogroup1']) : '';
        $terms = isset($_POST['terms']);

        $errors = array();

        if (empty($fname))
            $errors[] = "First Name is required.";
        if (empty($lname))
            $errors[] = "Last Name is required.";
        if (username_exists($username))
            $errors[] = "Username already taken.";
        if (!is_email($email))
            $errors[] = "Invalid email address.";
        if (email_exists($email))
            $errors[] = "Email already registered.";
        if (strlen($password) < 6)
            $errors[] = "Password must be at least 6 characters.";
        if ($password !== $confirm)
            $errors[] = "Passwords do not match.";
        if (!$terms)
            $errors[] = "You must agree to the terms.";

        if (!empty($errors)) {
            $error_msg = urlencode(implode(' ', $errors));
            wp_safe_redirect(add_query_arg('reg_error', $error_msg, wp_get_referer()));
            exit;
        }

        $user_id = wp_insert_user(array(
            'user_login' => $username,
            'user_pass' => $password,
            'user_email' => $email,
            'first_name' => $fname,
            'last_name' => $lname,
            'role' => 'subscriber'
        ));

        if (!is_wp_error($user_id)) {
            update_user_meta($user_id, 'gender', $gender);
             echo "<script>alert('User registered successfully!');</script>";
            wp_safe_redirect(home_url('/sign-in/?reg_success=1'));
            exit;
        } else {
            wp_safe_redirect(add_query_arg('reg_error', 'registration_failed', wp_get_referer()));
            exit;
        }
    }
});

