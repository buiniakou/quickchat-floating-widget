<?php
/**
 * Settings > QuickChat Widget.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'qcw_add_settings_page' );
add_action( 'admin_init', 'qcw_register_settings' );

/** Register the options page. */
function qcw_add_settings_page() {
	add_options_page(
		__( 'QuickChat Widget', 'quickchat-floating-widget' ),
		__( 'QuickChat Widget', 'quickchat-floating-widget' ),
		'manage_options',
		'qcw_settings',
		'qcw_render_settings'
	);
}

/** Register the option with the WordPress Settings API. */
function qcw_register_settings() {
	register_setting(
		'qcw_settings_group',
		'qcw_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'qcw_sanitize_settings',
		)
	);
}

/**
 * Normalize input and report channels that need a valid destination.
 *
 * @param mixed $input Submitted settings.
 * @return array
 */
function qcw_sanitize_settings( $input ) {
	$options = qcw_normalize_settings( $input );

	foreach ( qcw_channels() as $key => $name ) {
		if ( 'form' !== $key && $options['channels'][ $key ]['enabled'] && '' === $options['channels'][ $key ]['target'] ) {
			$options['channels'][ $key ]['enabled'] = false;
			add_settings_error(
				'qcw_settings',
				'qcw_invalid_' . $key,
				sprintf(
					/* translators: %s: channel name. */
					__( '%s needs a valid destination. Enter it and enable the channel again.', 'quickchat-floating-widget' ),
					$name
				)
			);
		}
	}

	return $options;
}

/**
 * Render a select field for a top-level setting.
 *
 * @param string $key Option name.
 * @param string $value Saved value.
 * @param array  $choices Values and labels.
 */
function qcw_settings_select( $key, $value, $choices ) {
	?>
	<select id="qcw_<?php echo esc_attr( $key ); ?>" name="qcw_settings[<?php echo esc_attr( $key ); ?>]">
		<?php foreach ( $choices as $option => $label ) : ?>
			<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $option, $value ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/** Render all three settings sections in a single form. */
function qcw_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options = qcw_settings();
	$hints   = array(
		'whatsapp'  => __( 'Example: +1 702 555 0123. Include the country code.', 'quickchat-floating-widget' ),
		'phone'     => __( 'Example: +1 702 555 0123.', 'quickchat-floating-widget' ),
		'sms'       => __( 'Example: +1 702 555 0123.', 'quickchat-floating-widget' ),
		'email'     => __( 'Example: hello@example.com.', 'quickchat-floating-widget' ),
		'messenger' => __( 'Enter a username or an m.me profile URL.', 'quickchat-floating-widget' ),
		'instagram' => __( 'Enter a handle or an instagram.com profile URL.', 'quickchat-floating-widget' ),
		'telegram'  => __( 'Enter a username or a t.me profile URL.', 'quickchat-floating-widget' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'QuickChat Widget', 'quickchat-floating-widget' ); ?></h1>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( 'qcw_settings_group' ); ?>
			<h2><?php esc_html_e( 'Channels', 'quickchat-floating-widget' ); ?></h2>
			<p><?php esc_html_e( 'Enable at least one channel to display the widget. Lower display-order numbers appear first.', 'quickchat-floating-widget' ); ?></p>

			<?php foreach ( qcw_channels() as $key => $name ) : ?>
				<?php
				$entry = $options['channels'][ $key ];
				$field = 'qcw_settings[channels][' . $key . ']';
				$id    = 'qcw_channel_' . $key;
				?>
				<details>
					<summary><strong><?php echo esc_html( $name ); ?></strong><?php
						if ( $entry['enabled'] ) {
							echo esc_html( ' — ' . __( 'Enabled', 'quickchat-floating-widget' ) );
						}
					?></summary>
					<p>
						<label><input type="checkbox" name="<?php echo esc_attr( $field . '[enabled]' ); ?>" value="1" <?php checked( $entry['enabled'] ); ?>> <?php esc_html_e( 'Enable channel', 'quickchat-floating-widget' ); ?></label>
					</p>
					<?php if ( 'form' !== $key ) : ?>
						<p>
							<label for="<?php echo esc_attr( $id . '_target' ); ?>"><?php esc_html_e( 'Destination', 'quickchat-floating-widget' ); ?></label><br>
							<input class="regular-text" id="<?php echo esc_attr( $id . '_target' ); ?>" name="<?php echo esc_attr( $field . '[target]' ); ?>" value="<?php echo esc_attr( $entry['target'] ); ?>" aria-describedby="<?php echo esc_attr( $id . '_hint' ); ?>">
							<br><span class="description" id="<?php echo esc_attr( $id . '_hint' ); ?>"><?php echo esc_html( $hints[ $key ] ); ?></span>
						</p>
					<?php else : ?>
						<p><?php
							printf(
								/* translators: %s: WordPress administration email. */
								esc_html__( 'Messages go to the WordPress administration email (%s).', 'quickchat-floating-widget' ),
								esc_html( get_option( 'admin_email' ) )
							);
						?></p>
					<?php endif; ?>
					<p>
						<label for="<?php echo esc_attr( $id . '_label' ); ?>"><?php esc_html_e( 'Tooltip label', 'quickchat-floating-widget' ); ?></label><br>
						<input class="regular-text" id="<?php echo esc_attr( $id . '_label' ); ?>" name="<?php echo esc_attr( $field . '[label]' ); ?>" value="<?php echo esc_attr( $entry['label'] ); ?>" placeholder="<?php echo esc_attr( $name ); ?>" maxlength="80">
					</p>
					<p>
						<label for="<?php echo esc_attr( $id . '_order' ); ?>"><?php esc_html_e( 'Display order', 'quickchat-floating-widget' ); ?></label>
						<input class="small-text" type="number" id="<?php echo esc_attr( $id . '_order' ); ?>" name="<?php echo esc_attr( $field . '[order]' ); ?>" value="<?php echo esc_attr( $entry['order'] ); ?>" min="1" max="99">
					</p>
					<?php if ( 'whatsapp' === $key ) : ?>
						<p>
							<label for="qcw_whatsapp_message"><?php esc_html_e( 'Prefilled message', 'quickchat-floating-widget' ); ?></label><br>
							<textarea class="large-text" id="qcw_whatsapp_message" name="qcw_settings[whatsapp_message]" rows="3" maxlength="1000"><?php echo esc_textarea( $options['whatsapp_message'] ); ?></textarea>
						</p>
					<?php endif; ?>
				</details>
			<?php endforeach; ?>

			<h2><?php esc_html_e( 'Design & Position', 'quickchat-floating-widget' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="qcw_color"><?php esc_html_e( 'Brand color', 'quickchat-floating-widget' ); ?></label></th>
					<td><input type="color" id="qcw_color" name="qcw_settings[color]" value="<?php echo esc_attr( $options['color'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="qcw_position"><?php esc_html_e( 'Position', 'quickchat-floating-widget' ); ?></label></th>
					<td><?php qcw_settings_select( 'position', $options['position'], array( 'right' => __( 'Bottom Right', 'quickchat-floating-widget' ), 'left' => __( 'Bottom Left', 'quickchat-floating-widget' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="qcw_size"><?php esc_html_e( 'Button size', 'quickchat-floating-widget' ); ?></label></th>
					<td><?php qcw_settings_select( 'size', $options['size'], array( 'small' => __( 'Small', 'quickchat-floating-widget' ), 'medium' => __( 'Medium', 'quickchat-floating-widget' ), 'large' => __( 'Large', 'quickchat-floating-widget' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="qcw_greeting"><?php esc_html_e( 'Greeting bubble', 'quickchat-floating-widget' ); ?></label></th>
					<td>
						<input class="regular-text" id="qcw_greeting" name="qcw_settings[greeting]" value="<?php echo esc_attr( $options['greeting'] ); ?>" maxlength="80">
						<p class="description"><?php esc_html_e( 'Leave blank to remove the greeting.', 'quickchat-floating-widget' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Pulse animation', 'quickchat-floating-widget' ); ?></th>
					<td><label><input type="checkbox" name="qcw_settings[pulse]" value="1" <?php checked( $options['pulse'] ); ?>> <?php esc_html_e( 'Pulse when the widget first appears', 'quickchat-floating-widget' ); ?></label></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Targeting & Schedule', 'quickchat-floating-widget' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="qcw_device"><?php esc_html_e( 'Device visibility', 'quickchat-floating-widget' ); ?></label></th>
					<td>
						<?php qcw_settings_select( 'device', $options['device'], array( 'both' => __( 'Both', 'quickchat-floating-widget' ), 'desktop' => __( 'Desktop only', 'quickchat-floating-widget' ), 'mobile' => __( 'Mobile only', 'quickchat-floating-widget' ) ) ); ?>
						<p class="description"><?php esc_html_e( 'Mobile means viewport widths below 768 pixels.', 'quickchat-floating-widget' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qcw_schedule"><?php esc_html_e( 'Business hours', 'quickchat-floating-widget' ); ?></label></th>
					<td><?php qcw_settings_select( 'schedule', $options['schedule'], array( 'off' => __( 'Disabled', 'quickchat-floating-widget' ), 'hide' => __( 'Show only during business hours', 'quickchat-floating-widget' ), 'badge' => __( 'Always show with Online/Offline badge', 'quickchat-floating-widget' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Daily hours', 'quickchat-floating-widget' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Start', 'quickchat-floating-widget' ); ?> <input type="time" name="qcw_settings[start]" value="<?php echo esc_attr( $options['start'] ); ?>"></label>
						<label><?php esc_html_e( 'End', 'quickchat-floating-widget' ); ?> <input type="time" name="qcw_settings[end]" value="<?php echo esc_attr( $options['end'] ); ?>"></label>
						<p class="description"><?php esc_html_e( 'An earlier end time runs overnight. Matching times mean open all day.', 'quickchat-floating-widget' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qcw_timezone"><?php esc_html_e( 'Timezone', 'quickchat-floating-widget' ); ?></label></th>
					<td>
						<select id="qcw_timezone" name="qcw_settings[timezone]">
							<option value=""><?php
								printf(
									/* translators: %s: current site timezone. */
									esc_html__( 'Use site timezone (%s)', 'quickchat-floating-widget' ),
									esc_html( wp_timezone_string() )
								);
							?></option>
							<?php foreach ( timezone_identifiers_list() as $timezone ) : ?>
								<option value="<?php echo esc_attr( $timezone ); ?>" <?php selected( $timezone, $options['timezone'] ); ?>><?php echo esc_html( str_replace( '_', ' ', $timezone ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="qcw_targeting"><?php esc_html_e( 'Page targeting', 'quickchat-floating-widget' ); ?></label></th>
					<td><?php qcw_settings_select( 'targeting', $options['targeting'], array( 'all' => __( 'Show on all pages', 'quickchat-floating-widget' ), 'exclude' => __( 'Exclude specific IDs', 'quickchat-floating-widget' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="qcw_excluded"><?php esc_html_e( 'Excluded IDs', 'quickchat-floating-widget' ); ?></label></th>
					<td>
						<input class="regular-text" id="qcw_excluded" name="qcw_settings[excluded]" value="<?php echo esc_attr( implode( ', ', $options['excluded'] ) ); ?>" aria-describedby="qcw_excluded_hint">
						<p class="description" id="qcw_excluded_hint"><?php esc_html_e( 'Separate page or post IDs with commas. The ID is the number after post= in the editor URL.', 'quickchat-floating-widget' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
