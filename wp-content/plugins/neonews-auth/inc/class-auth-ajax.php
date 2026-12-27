<?php
/**
 * Auth AJAX handlers (login, register, username check, lost password).
 * Extracted from wp-content/themes/neonews-theme/inc/auth-registration.php.
 *
 * @package NeoNewsAuth
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Auth_Ajax {

	public static function init() {
		add_action( 'wp_ajax_nopriv_neonews_ajax_login',          array( __CLASS__, 'handle_login' ) );
		add_action( 'wp_ajax_neonews_ajax_login',                 array( __CLASS__, 'handle_login' ) );

		add_action( 'wp_ajax_nopriv_neonews_ajax_register',       array( __CLASS__, 'handle_register' ) );
		// No logged-in hook for register (intentional).

		add_action( 'wp_ajax_nopriv_neonews_ajax_check_username', array( __CLASS__, 'handle_check_username' ) );
		add_action( 'wp_ajax_neonews_ajax_check_username',        array( __CLASS__, 'handle_check_username' ) );

		add_action( 'wp_ajax_nopriv_neonews_ajax_lost_password',  array( __CLASS__, 'handle_lost_password' ) );
	}

	// ── Login ────────────────────────────────────────────────────────────────

	public static function handle_login() {
		// Soft nonce check — return fresh nonce if expired so JS can auto-retry.
		if ( ! check_ajax_referer( 'neonews_nonce', 'nonce', false ) ) {
			wp_send_json_error( array(
				'message'     => __( 'Session expired — please try again.', 'neonews-auth' ),
				'code'        => 'nonce_fail',
				'fresh_nonce' => wp_create_nonce( 'neonews_nonce' ),
			) );
		}

		$username = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
		$password = isset( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : '';
		$remember = ! empty( $_POST['rememberme'] );

		if ( '' === $username || '' === $password ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your username and password.', 'neonews-auth' ) ) );
		}

		$user = wp_authenticate( $username, $password );

		if ( is_wp_error( $user ) ) {
			$code = $user->get_error_code();
			if ( in_array( $code, array( 'invalid_username', 'invalid_email' ), true ) ) {
				$msg = __( 'No account found with that username or email.', 'neonews-auth' );
			} elseif ( 'incorrect_password' === $code ) {
				$msg = __( 'Incorrect password. Please try again.', 'neonews-auth' );
			} else {
				$msg = wp_strip_all_tags( $user->get_error_message() );
			}
			wp_send_json_error( array( 'message' => $msg ) );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember, false );
		do_action( 'wp_login', $user->user_login, $user );

		if ( $remember ) {
			add_filter( 'auth_cookie_expiration', function( $length ) {
				return 30 * DAY_IN_SECONDS;
			} );
			wp_set_auth_cookie( $user->ID, true, false );
		}

		wp_send_json_success( array(
			'redirect' => self::get_account_url(),
			'message'  => __( 'Signed in successfully!', 'neonews-auth' ),
		) );
	}

	// ── Register ─────────────────────────────────────────────────────────────

	public static function handle_register() {
		check_ajax_referer( 'neonews_nonce', 'nonce' );

		if ( ! function_exists( 'neonews_is_feature_enabled' ) || ! neonews_is_feature_enabled( 'auth_allow_registration' ) ) {
			wp_send_json_error( array( 'message' => __( 'Registration is currently disabled.', 'neonews-auth' ) ) );
		}

		if ( function_exists( 'neonews_verify_captcha' ) ) {
			$captcha = neonews_verify_captcha( 'register' );
			if ( is_wp_error( $captcha ) ) {
				wp_send_json_error( array( 'message' => $captcha->get_error_message() ) );
			}
		}

		$fields = function_exists( 'neonews_get_registration_fields' ) ? neonews_get_registration_fields() : array();

		$email    = '';
		$password = '';
		$meta     = array();

		foreach ( $fields as $field ) {
			if ( isset( $field['system'] ) && 'username' === $field['system'] ) {
				continue;
			}

			$post_key = 'reg_' . $field['key'];
			$raw      = isset( $_POST[ $post_key ] ) ? wp_unslash( $_POST[ $post_key ] ) : '';
			$value    = 'textarea' === $field['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );

			if ( ! empty( $field['required'] ) && '' === $value ) {
				/* translators: %s: field label */
				wp_send_json_error( array( 'message' => sprintf( __( 'Please fill in %s.', 'neonews-auth' ), $field['label'] ) ) );
			}

			if ( isset( $field['system'] ) && 'email' === $field['system'] ) {
				$email = sanitize_email( $value );
				if ( ! is_email( $email ) ) {
					wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'neonews-auth' ) ) );
				}
				continue;
			}

			if ( isset( $field['system'] ) && 'password' === $field['system'] ) {
				$password = $raw;
				if ( strlen( $password ) < 8 ) {
					wp_send_json_error( array( 'message' => __( 'Password must be at least 8 characters.', 'neonews-auth' ) ) );
				}
				continue;
			}

			if ( '' !== $value && ! empty( $field['meta_key'] ) ) {
				$meta[ $field['meta_key'] ] = $value;
			}
		}

		if ( empty( $email ) || empty( $password ) ) {
			wp_send_json_error( array( 'message' => __( 'Email and password are required.', 'neonews-auth' ) ) );
		}

		if ( email_exists( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'That email is already registered. Try signing in or reset your password.', 'neonews-auth' ) ) );
		}

		$username_field_shown = false;
		foreach ( $fields as $_f ) {
			if ( isset( $_f['system'] ) && 'username' === $_f['system'] ) {
				$username_field_shown = true;
				break;
			}
		}

		if ( $username_field_shown ) {
			if ( empty( $_POST['user_login'] ) ) {
				wp_send_json_error( array( 'message' => __( 'Please choose a username.', 'neonews-auth' ) ) );
			}
			$username = sanitize_user( wp_unslash( $_POST['user_login'] ), true );
			if ( strlen( $username ) < 3 ) {
				wp_send_json_error( array( 'message' => __( 'Username must be at least 3 characters.', 'neonews-auth' ) ) );
			}
			if ( username_exists( $username ) ) {
				wp_send_json_error( array( 'message' => __( 'That username is already taken. Please choose another.', 'neonews-auth' ) ) );
			}
		} else {
			$username = function_exists( 'neonews_generate_username_from_email' )
				? neonews_generate_username_from_email( $email )
				: self::generate_username_from_email( $email );
		}

		$user_id = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
		}

		$first   = $meta['first_name'] ?? '';
		$last    = $meta['last_name'] ?? '';
		$display = trim( $first . ' ' . $last );
		if ( '' !== $display ) {
			wp_update_user( array(
				'ID'           => $user_id,
				'display_name' => $display,
				'first_name'   => $first,
				'last_name'    => $last,
			) );
		}

		foreach ( $meta as $meta_key => $meta_value ) {
			if ( in_array( $meta_key, array( 'first_name', 'last_name' ), true ) ) {
				continue;
			}
			update_user_meta( $user_id, $meta_key, $meta_value );
		}

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		wp_send_json_success( array(
			'redirect' => self::get_account_url(),
			'message'  => __( 'Account created successfully!', 'neonews-auth' ),
		) );
	}

	// ── Username availability check ───────────────────────────────────────────

	public static function handle_check_username() {
		check_ajax_referer( 'neonews_nonce', 'nonce' );

		$username = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';

		if ( strlen( $username ) < 3 ) {
			wp_send_json_error( array( 'message' => __( 'Username must be at least 3 characters.', 'neonews-auth' ) ) );
		}
		if ( ! validate_username( $username ) ) {
			wp_send_json_error( array( 'message' => __( 'Username can only contain letters, numbers, spaces, _, -, and .', 'neonews-auth' ) ) );
		}
		if ( username_exists( $username ) ) {
			wp_send_json_error( array( 'message' => __( 'That username is already taken.', 'neonews-auth' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Username is available!', 'neonews-auth' ) ) );
	}

	// ── Lost password ─────────────────────────────────────────────────────────

	public static function handle_lost_password() {
		check_ajax_referer( 'neonews_nonce', 'nonce' );

		$email = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'neonews-auth' ) ) );
		}

		$user = get_user_by( 'email', $email );

		if ( ! $user ) {
			wp_send_json_error( array(
				'message' => __( 'No account found with that email. Please sign up to create one.', 'neonews-auth' ),
				'code'    => 'not_found',
			) );
		}

		$result = retrieve_password( $user->user_login );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message' => __( 'Password reset email sent. Check your inbox and follow the link to choose a new password.', 'neonews-auth' ),
		) );
	}

	// ── Helpers ───────────────────────────────────────────────────────────────

	private static function get_account_url() {
		if ( function_exists( 'neonews_get_account_url' ) ) {
			return neonews_get_account_url();
		}
		$page = get_page_by_path( 'my-account' );
		return $page ? get_permalink( $page ) : wp_login_url();
	}

	private static function generate_username_from_email( $email ) {
		$local  = sanitize_user( current( explode( '@', $email ) ), true );
		$local  = '' === $local ? 'user' : $local;
		$username = $local;
		$suffix   = 1;
		while ( username_exists( $username ) ) {
			$username = $local . $suffix;
			++$suffix;
		}
		return $username;
	}
}
