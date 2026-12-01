<?php
/**
 * Frontend assets and widget markup.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'qcw_enqueue_widget' );
add_action( 'wp_footer', 'qcw_render_widget', 15 );

/**
 * Resolve the renderable configuration for the current frontend request.
 *
 * @return array|null
 */
function qcw_widget_config() {
	static $resolved = false;
	static $config   = null;

	if ( $resolved ) {
		return $config;
	}
	$resolved = true;
	$options  = qcw_settings();

	if ( 'exclude' === $options['targeting'] && ( is_singular() || is_home() ) && in_array( get_queried_object_id(), $options['excluded'], true ) ) {
		return null;
	}

	$channels = array();
	foreach ( qcw_channels() as $key => $name ) {
		$channel = $options['channels'][ $key ];
		if ( $channel['enabled'] && ( 'form' === $key || '' !== $channel['target'] ) ) {
			$channel['label']  = '' !== $channel['label'] ? $channel['label'] : $name;
			$channels[ $key ] = $channel;
		}
	}

	if ( empty( $channels ) ) {
		return null;
	}
	// PHP 7.4 sorts need an explicit tie-breaker for consistent channel order.
	$default_order = array_flip( array_keys( qcw_channels() ) );
	uksort(
		$channels,
		static function ( $first, $second ) use ( $channels, $default_order ) {
			$comparison = $channels[ $first ]['order'] <=> $channels[ $second ]['order'];
			return $comparison ?: $default_order[ $first ] <=> $default_order[ $second ];
		}
	);

	$options['channels'] = $channels;
	$config              = $options;

	return $config;
}

/** Load local assets only when the page can display a widget. */
function qcw_enqueue_widget() {
	if ( null === qcw_widget_config() ) {
		return;
	}

	wp_enqueue_style( 'qcw_widget', plugins_url( 'assets/css/widget.css', QCW_FILE ), array(), QCW_VERSION );
	wp_enqueue_script( 'qcw_widget', plugins_url( 'assets/js/widget.js', QCW_FILE ), array(), QCW_VERSION, true );
}

/**
 * Pick black or white based on the button color's relative luminance.
 *
 * @param string $color Sanitized HEX color.
 * @return string
 */
function qcw_contrast_color( $color ) {
	$hex = substr( $color, 1 );

	$linear = array_map(
		static function ( $pair ) {
			$value = hexdec( $pair ) / 255;
			return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		},
		str_split( $hex, 2 )
	);

	$luminance = $linear[0] * 0.2126 + $linear[1] * 0.7152 + $linear[2] * 0.0722;
	return $luminance > 0.179 ? '#000000' : '#ffffff';
}

/** Print the widget and, when enabled, the contact dialog. */
function qcw_render_widget() {
	$config = qcw_widget_config();
	if ( null === $config ) {
		return;
	}

	require_once __DIR__ . '/icons.php';

	$classes = array( 'qcw_widget', 'qcw_' . $config['position'], 'qcw_' . $config['size'] );
	if ( $config['pulse'] ) {
		$classes[] = 'qcw_pulse';
	}

	$style = '--qcw_brand:' . $config['color'] . ';--qcw_contrast:' . qcw_contrast_color( $config['color'] );
	?>
	<aside id="qcw_widget" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( $style ); ?>"
		aria-label="<?php esc_attr_e( 'Contact options', 'quickchat-floating-widget' ); ?>"
		data-device="<?php echo esc_attr( $config['device'] ); ?>"
		data-schedule="<?php echo esc_attr( $config['schedule'] ); ?>"
		data-start="<?php echo esc_attr( $config['start'] ); ?>"
		data-end="<?php echo esc_attr( $config['end'] ); ?>"
		data-timezone="<?php echo esc_attr( $config['timezone'] ?: wp_timezone_string() ); ?>" hidden>
		<button type="button" class="qcw_control qcw_launcher" aria-expanded="false" aria-controls="qcw_channels"
			<?php if ( 'badge' === $config['schedule'] ) : ?>
				aria-describedby="qcw_badge"
			<?php endif; ?>
			aria-label="<?php esc_attr_e( 'Open contact options', 'quickchat-floating-widget' ); ?>"
			data-open-label="<?php esc_attr_e( 'Open contact options', 'quickchat-floating-widget' ); ?>"
			data-close-label="<?php esc_attr_e( 'Close contact options', 'quickchat-floating-widget' ); ?>">
			<span class="qcw_launcher_idle"><?php qcw_icon( 'chat' ); ?></span>
			<span class="qcw_launcher_close"><?php qcw_icon( 'close' ); ?></span>
		</button>
		<div class="qcw_bubble">
			<?php if ( '' !== $config['greeting'] ) : ?>
				<span class="qcw_greeting" aria-hidden="true"><?php echo esc_html( $config['greeting'] ); ?></span>
			<?php endif; ?>
			<?php if ( 'badge' === $config['schedule'] ) : ?>
				<span id="qcw_badge" class="qcw_badge" hidden data-online="<?php esc_attr_e( 'Online', 'quickchat-floating-widget' ); ?>" data-offline="<?php esc_attr_e( 'Offline', 'quickchat-floating-widget' ); ?>"></span>
			<?php endif; ?>
		</div>
		<ul class="qcw_menu" id="qcw_channels" role="list" aria-hidden="true" inert>
			<?php foreach ( $config['channels'] as $key => $channel ) : ?>
				<li>
					<?php if ( 'form' === $key ) : ?>
						<button type="button" class="qcw_control qcw_channel qcw_form_trigger" aria-haspopup="dialog" aria-controls="qcw_dialog" aria-label="<?php echo esc_attr( $channel['label'] ); ?>">
							<?php qcw_icon( $key ); ?>
							<span class="qcw_tooltip" aria-hidden="true"><?php echo esc_html( $channel['label'] ); ?></span>
						</button>
					<?php else : ?>
						<?php
						$url   = esc_url( qcw_contact_url( $key, $channel['target'] ), array( 'https', 'mailto', 'sms', 'tel' ) );
						$query = '';
						if ( 'whatsapp' === $key && '' !== $config['whatsapp_message'] ) {
							// Escape the encoded query separately so esc_url() preserves the base URL and the message keeps line breaks.
							$query = '?text=' . rawurlencode( $config['whatsapp_message'] );
						}
						?>
						<a class="qcw_control qcw_channel" aria-label="<?php echo esc_attr( $channel['label'] ); ?>" href="<?php echo esc_attr( $url . $query ); ?>">
							<?php qcw_icon( $key ); ?>
							<span class="qcw_tooltip" aria-hidden="true"><?php echo esc_html( $channel['label'] ); ?></span>
						</a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</aside>

	<?php
	if ( isset( $config['channels']['form'] ) ) {
		qcw_render_contact_dialog( $style );
	}
}

/**
 * Print the AJAX contact form. A fresh nonce is requested on submit.
 *
 * @param string $style Sanitized CSS custom properties.
 */
function qcw_render_contact_dialog( $style ) {
	?>
	<dialog id="qcw_dialog" class="qcw_dialog" aria-labelledby="qcw_dialog_title" style="<?php echo esc_attr( $style ); ?>">
		<div class="qcw_dialog_header">
			<h2 id="qcw_dialog_title"><?php esc_html_e( 'Send us a message', 'quickchat-floating-widget' ); ?></h2>
			<button type="button" class="qcw_control qcw_dismiss" aria-label="<?php esc_attr_e( 'Close contact form', 'quickchat-floating-widget' ); ?>"><?php qcw_icon( 'close' ); ?></button>
		</div>
		<form class="qcw_form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-error="<?php esc_attr_e( 'Your message could not be sent. Please try again.', 'quickchat-floating-widget' ); ?>"
			data-sending="<?php esc_attr_e( 'Sending your message…', 'quickchat-floating-widget' ); ?>">
			<label for="qcw_name"><?php esc_html_e( 'Name', 'quickchat-floating-widget' ); ?></label>
			<input id="qcw_name" name="qcw_name" type="text" autocomplete="name" maxlength="100" required autofocus>
			<label for="qcw_email"><?php esc_html_e( 'Email', 'quickchat-floating-widget' ); ?></label>
			<input id="qcw_email" name="qcw_email" type="email" autocomplete="email" maxlength="254" required>
			<label for="qcw_message"><?php esc_html_e( 'Message', 'quickchat-floating-widget' ); ?></label>
			<textarea id="qcw_message" name="qcw_message" rows="4" maxlength="3000" required></textarea>
			<div hidden>
				<label for="qcw_website"><?php esc_html_e( 'Leave this field empty', 'quickchat-floating-widget' ); ?></label>
				<input id="qcw_website" name="qcw_website" type="text" tabindex="-1" autocomplete="off">
			</div>
			<p class="qcw_status" role="status" aria-atomic="true"></p>
			<button type="submit" class="qcw_control qcw_submit"><?php esc_html_e( 'Send message', 'quickchat-floating-widget' ); ?></button>
		</form>
	</dialog>
	<?php
}
