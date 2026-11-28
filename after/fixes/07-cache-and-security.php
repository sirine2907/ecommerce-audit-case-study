<?php
/**
 * Fix 07: page cache and admin account (audit P7, X1).
 *
 * The plugin install and the wp-config.php changes are in 07-cache-and-security.sh.
 *
 * Run with: wp eval-file after/fixes/07-cache-and-security.php
 */

// P7: Cache Enabler saves each page as an HTML file the first time someone
// opens it, and sends that file to the next visitors without running
// WordPress, WooCommerce and the theme again.
//
// What it does not cache:
// - cart, checkout and "my account": WooCommerce marks them as not cacheable;
// - visitors who are logged in, or who have something in their cart, so the
//   cart count in the header is always right;
// - addresses with "?" in them (search, sorting).
$settings = get_option( 'cache_enabler', array() );

$settings['excluded_cookies'] = '/^(wp-postpass_|wordpress_logged_in_|comment_author_|woocommerce_items_in_cart|wp_woocommerce_session_)/';

// Clear the cache when the shop changes, so nobody sees an old price or
// product. Stock changes after an order are handled by the plugin itself.
$settings['clear_site_cache_on_saved_post']    = 1;
$settings['clear_site_cache_on_saved_term']    = 1;
$settings['clear_site_cache_on_changed_plugin'] = 1;

// And in any case, build every page again after 12 hours.
$settings['cache_expires']     = 1;
$settings['cache_expiry_time'] = 12;

update_option( 'cache_enabler', $settings );
do_action( 'cache_enabler_clear_complete_cache' );

// X1: the only administrator was "admin" with the password "admin", the first
// pair anyone tries. A new administrator gets a name that isn't guessable and
// a random 24-character password. The old account is deleted and its pages
// and products are given to the new one.
//
// The login is written to .local/admin-login.txt, next to the site, which is
// not in the repository. On a real shop it would go in a password manager.
$new_login = 'gerance-fakhar';

if ( ! username_exists( $new_login ) ) {
	$password = wp_generate_password( 24, true, true );
	$user_id  = wp_insert_user(
		array(
			'user_login'   => $new_login,
			'user_pass'    => $password,
			'user_email'   => 'gerance@fakhar.example',
			'display_name' => 'Fakhar',
			'role'         => 'administrator',
		)
	);
	if ( is_wp_error( $user_id ) ) {
		WP_CLI::error( $user_id->get_error_message() );
	}
	file_put_contents( ABSPATH . '../admin-login.txt', "Login: $new_login\nPassword: $password\n" );

	$old_admin = get_user_by( 'login', 'admin' );
	if ( $old_admin ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $old_admin->ID, $user_id );
	}
}

WP_CLI::success( 'Fix 07: page cache set up, admin account replaced.' );
