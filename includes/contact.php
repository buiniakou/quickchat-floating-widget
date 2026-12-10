<?php
/**
 * Public AJAX endpoints for the contact form.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_qcw_nonce', 'qcw_contact_nonce' );
add_action( 'wp_ajax_nopriv_qcw_nonce', 'qcw_contact_nonce' );
add_action( 'wp_ajax_qcw_send', 'qcw_send_contact' );
add_action( 'wp_ajax_nopriv_qcw_send', 'qcw_send_contact' );

/** Check that the visitor is submitting to an enabled contact form. */
function qcw_require_contact_form() {
	nocache_headers();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		header( 'Allow: POST' );
		wp_send_json_error( array( 'message' => __( 'This request must use POST.', 'quickchat-floating-widget' ) ), 405 );
	}

	$options = qcw_settings();
	if ( ! $options['channels']['form']['enabled'] ) {
		wp_send_json_error( array( 'message' => __( 'The contact form is currently unavailable.', 'quickchat-floating-widget' ) ), 403 );
	}
}

/** Issue a fresh nonce without embedding it in a cached frontend page. */
function qcw_contact_nonce() {
	qcw_require_contact_form();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'qcw_send' ) ) );
}

/**
 * Read and unslash a string from the contact form request.
 *
 * @param string $key Field name.
 * @return string
 */
function qcw_post_value( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- The caller checks the nonce and sanitizes each field for its context.
	return wp_unslash( qcw_string( $_POST, $key ) );
}

/**
 * Rate-limit valid attempts with a 10-minute transient per IP fingerprint.
 *
 * @return bool Whether this attempt can proceed.
 */
function qcw_contact_allowed() {
	// Trust the direct request address supplied by the web server.
	$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$binary  = filter_var( $address, FILTER_VALIDATE_IP ) ? inet_pton( $address ) : '';
	$key     = 'qcw_rate_' . hash_hmac( 'sha256', $binary, wp_salt( 'nonce' ) );
	$now     = time();
	$bucket  = get_transient( $key );

	if ( ! is_array( $bucket ) || $bucket['expires'] <= $now ) {
		$bucket = array( 'expires' => $now + 10 * MINUTE_IN_SECONDS, 'count' => 0 );
	}
	if ( $bucket['count'] >= 5 ) {
		header( 'Retry-After: ' . ( $bucket['expires'] - $now ) );
		return false;
	}

	++$bucket['count'];
	set_transient( $key, $bucket, $bucket['expires'] - $now );
	return true;
}

/** Validate the public submission and hand it to WordPress mail. */
function qcw_send_contact() {
	qcw_require_contact_form();
	if ( '' === qcw_post_value( 'qcw_nonce' ) || ! check_ajax_referer( 'qcw_send', 'qcw_nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'The form session expired. Please try again.', 'quickchat-floating-widget' ) ), 403 );
	}

	$success = array( 'message' => __( 'Thanks! Your message has been sent.', 'quickchat-floating-widget' ) );
	if ( '' !== qcw_post_value( 'qcw_website' ) ) {
		wp_send_json_success( $success );
	}

	$raw_name    = qcw_post_value( 'qcw_name' );
	$raw_email   = trim( qcw_post_value( 'qcw_email' ) );
	$raw_message = qcw_post_value( 'qcw_message' );
	$name        = sanitize_text_field( $raw_name );
	$email       = sanitize_email( $raw_email );
	$message     = str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( $raw_message ) );

	// Byte limits allow multibyte text up to the form's character limits.
	if ( strlen( $raw_name ) > 400 || strlen( $raw_email ) > 254 || strlen( $raw_message ) > 12000 || '' === $name || ! is_email( $raw_email ) || $email !== $raw_email || '' === $message ) {
		wp_send_json_error( array( 'message' => __( 'Enter your name, a valid email address, and a message within the form limits.', 'quickchat-floating-widget' ) ), 422 );
	}

	$recipient = sanitize_email( get_option( 'admin_email' ) );
	if ( ! is_email( $recipient ) ) {
		wp_send_json_error( array( 'message' => __( 'The contact form is currently unavailable.', 'quickchat-floating-widget' ) ), 503 );
	}
	if ( ! qcw_contact_allowed() ) {
		wp_send_json_error( array( 'message' => __( 'Too many messages were sent. Please try again in a few minutes.', 'quickchat-floating-widget' ) ), 429 );
	}

	$subject = __( 'New QuickChat contact message', 'quickchat-floating-widget' );
	$body    = sprintf(
		/* translators: 1: visitor name, 2: visitor email, 3: message. */
		__( "Name: %1\$s\nEmail: %2\$s\n\n%3\$s", 'quickchat-floating-widget' ),
		$name,
		$email,
		$message
	);

	if ( ! wp_mail( $recipient, $subject, $body, array( 'Reply-To: ' . $email ) ) ) {
		wp_send_json_error( array( 'message' => __( 'Your message could not be sent. Please try again.', 'quickchat-floating-widget' ) ), 500 );
	}

	if ( qcw_settings()['track_clicks'] ) {
		qcw_stats_record( 'form_sent' );
	}
	wp_send_json_success( $success );
}
