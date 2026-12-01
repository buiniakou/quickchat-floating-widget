<?php
/**
 * Plugin options and contact destinations.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the supported channels in their default display order.
 *
 * @return array<string, string>
 */
function qcw_channels() {
	return array(
		'whatsapp'  => __( 'WhatsApp', 'quickchat-floating-widget' ),
		'phone'     => __( 'Phone Call', 'quickchat-floating-widget' ),
		'sms'       => __( 'SMS', 'quickchat-floating-widget' ),
		'email'     => __( 'Email', 'quickchat-floating-widget' ),
		'messenger' => __( 'Facebook Messenger', 'quickchat-floating-widget' ),
		'instagram' => __( 'Instagram', 'quickchat-floating-widget' ),
		'telegram'  => __( 'Telegram', 'quickchat-floating-widget' ),
		'form'      => __( 'Contact Form', 'quickchat-floating-widget' ),
	);
}

/**
 * Get saved settings with defaults for missing fields.
 *
 * @return array
 */
function qcw_settings() {
	return qcw_normalize_settings( get_option( 'qcw_settings', array() ) );
}

/**
 * Return a string value from an options or request array.
 *
 * @param array  $values Source values.
 * @param string $key Field name.
 * @return string
 */
function qcw_string( $values, $key ) {
	return isset( $values[ $key ] ) && is_string( $values[ $key ] ) ? $values[ $key ] : '';
}

/**
 * Validate an option against its supported values.
 *
 * @param string $value Candidate value.
 * @param array  $allowed Supported values, with the default first.
 * @return string
 */
function qcw_choice( $value, $allowed ) {
	return in_array( $value, $allowed, true ) ? $value : $allowed[0];
}

/**
 * Normalize a saved or submitted option array.
 *
 * @param mixed $input Option value.
 * @return array
 */
function qcw_normalize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$channels = isset( $input['channels'] ) && is_array( $input['channels'] ) ? $input['channels'] : array();
	$options  = array( 'channels' => array() );
	$order    = 0;

	foreach ( array_keys( qcw_channels() ) as $key ) {
		++$order;
		$entry      = isset( $channels[ $key ] ) && is_array( $channels[ $key ] ) ? $channels[ $key ] : array();
		$priority   = filter_var( $entry['order'] ?? null, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 99 ) ) );
		$target     = qcw_string( $entry, 'target' );
		$normalized = qcw_normalize_target( $key, $target );

		$options['channels'][ $key ] = array(
			'enabled' => isset( $entry['enabled'] ) && in_array( $entry['enabled'], array( '1', 1, true ), true ),
			'target'  => $normalized,
			'label'   => sanitize_text_field( qcw_string( $entry, 'label' ) ),
			'order'   => false === $priority ? $order : $priority,
		);
	}

	$options['whatsapp_message'] = str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( qcw_string( $input, 'whatsapp_message' ) ) );
	$options['color']            = sanitize_hex_color( qcw_string( $input, 'color' ) ) ?: '#134e61';
	if ( 4 === strlen( $options['color'] ) ) {
		$hex              = substr( $options['color'], 1 );
		$options['color'] = '#' . $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$options['position']         = qcw_choice( qcw_string( $input, 'position' ), array( 'right', 'left' ) );
	$options['size']             = qcw_choice( qcw_string( $input, 'size' ), array( 'medium', 'small', 'large' ) );
	$options['greeting']         = isset( $input['greeting'] ) ? sanitize_text_field( qcw_string( $input, 'greeting' ) ) : __( 'Chat with us!', 'quickchat-floating-widget' );
	$options['pulse']            = isset( $input['pulse'] ) && in_array( $input['pulse'], array( '1', 1, true ), true );
	$options['device']           = qcw_choice( qcw_string( $input, 'device' ), array( 'both', 'desktop', 'mobile' ) );
	$options['schedule']         = qcw_choice( qcw_string( $input, 'schedule' ), array( 'off', 'hide', 'badge' ) );
	$options['start']            = qcw_time( qcw_string( $input, 'start' ), '09:00' );
	$options['end']              = qcw_time( qcw_string( $input, 'end' ), '17:00' );

	$timezone            = qcw_string( $input, 'timezone' );
	$options['timezone'] = in_array( $timezone, timezone_identifiers_list(), true ) ? $timezone : '';
	$options['targeting'] = qcw_choice( qcw_string( $input, 'targeting' ), array( 'all', 'exclude' ) );

	$excluded = $input['excluded'] ?? '';
	$ids      = is_array( $excluded ) ? $excluded : preg_split( '/[\s,]+/', is_string( $excluded ) ? $excluded : '', -1, PREG_SPLIT_NO_EMPTY );
	$options['excluded'] = array();

	foreach ( $ids as $id ) {
		if ( ( is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ) && (int) $id > 0 ) {
			$options['excluded'][] = (int) $id;
		}
	}

	$options['excluded'] = array_values( array_unique( $options['excluded'] ) );
	return $options;
}

/**
 * Validate an HH:MM time in 24-hour format.
 *
 * @param string $value Submitted time.
 * @param string $fallback Default time.
 * @return string
 */
function qcw_time( $value, $fallback ) {
	return preg_match( '/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $value ) ? $value : $fallback;
}

/**
 * Return a canonical destination, or an empty string if invalid.
 *
 * @param string $channel Channel identifier.
 * @param string $value Configured phone number, email address, handle or profile URL.
 * @return string
 */
function qcw_normalize_target( $channel, $value ) {
	$value = trim( $value );

	switch ( $channel ) {
		case 'whatsapp':
		case 'phone':
		case 'sms':
			$value = preg_replace( '/[\s().-]+/', '', $value );
			if ( 'whatsapp' === $channel ) {
				$value = substr( $value, 0, 1 ) === '+' ? substr( $value, 1 ) : $value;
				return preg_match( '/\A[1-9][0-9]{6,14}\z/', $value ) ? $value : '';
			}
			return preg_match( '/\A\+?[0-9]{3,15}\z/', $value ) ? $value : '';

		case 'email':
			return is_email( $value ) ? sanitize_email( $value ) : '';

		case 'messenger':
		case 'instagram':
		case 'telegram':
			$hosts = array(
				'messenger' => array( 'm.me', 'www.m.me' ),
				'instagram' => array( 'instagram.com', 'www.instagram.com' ),
				'telegram'  => array( 't.me', 'www.t.me', 'telegram.me' ),
			);

			if ( preg_match( '~\A(?:https?://|[^/]+/)~i', $value ) ) {
				$url = preg_match( '~\Ahttps?://~i', $value ) ? $value : 'https://' . $value;
				$url = wp_parse_url( $url );
				if ( ! is_array( $url ) || ! in_array( strtolower( $url['host'] ?? '' ), $hosts[ $channel ], true ) || isset( $url['user'] ) || isset( $url['port'] ) ) {
					return '';
				}
				$value = preg_replace( '~\A/([^/]+)/?\z~', '$1', $url['path'] ?? '' );
			}

			$value   = ltrim( $value, '@' );
			$pattern = 'telegram' === $channel ? '/\A[a-z0-9_]{1,64}\z/i' : '/\A[a-z0-9_][a-z0-9._-]{0,99}\z/i';
			return preg_match( $pattern, $value ) ? $value : '';
	}

	return '';
}

/**
 * Build an outbound link from a validated destination.
 *
 * @param string $channel Channel identifier.
 * @param string $target Validated destination.
 * @return string
 */
function qcw_contact_url( $channel, $target ) {
	switch ( $channel ) {
		case 'whatsapp':
			return 'https://wa.me/' . $target;
		case 'phone':
			return 'tel:' . $target;
		case 'sms':
			return 'sms:' . $target;
		case 'email':
			// A URI must encode valid email characters that have URI syntax meaning.
			return 'mailto:' . str_replace( '%40', '@', rawurlencode( $target ) );
		case 'messenger':
			return 'https://m.me/' . rawurlencode( $target );
		case 'instagram':
			return 'https://instagram.com/' . rawurlencode( $target );
		case 'telegram':
			return 'https://t.me/' . rawurlencode( $target );
	}

	return '';
}
