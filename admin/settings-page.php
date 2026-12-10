<?php
/**
 * Settings > QuickChat Widget.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/includes/icons.php';
require_once dirname( __DIR__ ) . '/includes/appearance.php';

add_action( 'admin_menu', 'qcw_add_settings_page' );
add_action( 'admin_init', 'qcw_register_settings' );
add_action( 'admin_enqueue_scripts', 'qcw_admin_assets' );
add_filter( 'plugin_action_links_' . plugin_basename( QCW_FILE ), 'qcw_action_links' );
add_filter( 'admin_footer_text', 'qcw_admin_footer_text' );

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
 * Load the settings styles, the live preview and the widget stylesheet it reuses.
 *
 * @param string $hook Current admin page.
 */
function qcw_admin_assets( $hook ) {
	if ( 'settings_page_qcw_settings' !== $hook ) {
		return;
	}

	$base = plugin_dir_url( QCW_FILE );
	wp_enqueue_style( 'qcw_widget', $base . 'assets/css/widget.css', array(), QCW_VERSION );
	wp_enqueue_style( 'qcw_admin', $base . 'admin/admin.css', array( 'qcw_widget' ), QCW_VERSION );
	wp_enqueue_script( 'qcw_admin', $base . 'admin/admin.js', array(), QCW_VERSION, true );
}

/**
 * Add a Settings link to the plugin's row on the Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function qcw_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=qcw_settings' ) ),
			esc_html__( 'Settings', 'quickchat-floating-widget' )
		)
	);
	return $links;
}

/**
 * Credit the developer in the admin footer of the settings page.
 *
 * @param string $text Default footer text.
 * @return string
 */
function qcw_admin_footer_text( $text ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'settings_page_qcw_settings' !== $screen->id ) {
		return $text;
	}

	return sprintf(
		/* translators: 1: plugin name and version, 2: developer link. */
		esc_html__( '%1$s · Developed by %2$s', 'quickchat-floating-widget' ),
		esc_html( 'QuickChat Floating Widget ' . QCW_VERSION ),
		'<a href="' . esc_url( QCW_AUTHOR_URI ) . '" target="_blank" rel="noopener">' . esc_html( QCW_AUTHOR ) . '</a>'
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
	$raw     = is_array( $input ) && isset( $input['channels'] ) && is_array( $input['channels'] ) ? $input['channels'] : array();

	foreach ( qcw_channels() as $key => $name ) {
		if ( 'form' === $key || '' !== $options['channels'][ $key ]['target'] ) {
			continue;
		}

		$submitted = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? trim( qcw_string( $raw[ $key ], 'target' ) ) : '';
		if ( '' !== $submitted ) {
			$options['channels'][ $key ]['enabled'] = false;
			add_settings_error(
				'qcw_settings',
				'qcw_invalid_' . $key,
				sprintf(
					/* translators: 1: channel name, 2: submitted destination. */
					__( '%1$s: “%2$s” is not a valid destination, so the channel was turned off. Check the format and save again.', 'quickchat-floating-widget' ),
					$name,
					$submitted
				)
			);
		} elseif ( $options['channels'][ $key ]['enabled'] ) {
			$options['channels'][ $key ]['enabled'] = false;
			add_settings_error(
				'qcw_settings',
				'qcw_invalid_' . $key,
				sprintf(
					/* translators: %s: channel name. */
					__( '%s needs a destination. Enter it and enable the channel again.', 'quickchat-floating-widget' ),
					$name
				)
			);
		}
	}

	return $options;
}

/**
 * Render a group of radio buttons styled as a segmented control.
 *
 * @param string $key Option name.
 * @param string $value Saved value.
 * @param array  $choices Values and labels.
 */
function qcw_admin_segmented( $key, $value, $choices ) {
	?>
	<div class="qcw_segmented">
		<?php foreach ( $choices as $option => $label ) : ?>
			<label>
				<input type="radio" name="qcw_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $option ); ?>" <?php checked( $option, $value ); ?>>
				<span><?php echo esc_html( $label ); ?></span>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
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

/**
 * Render an on/off switch backed by a checkbox.
 *
 * @param string $name Field name.
 * @param bool   $checked Current state.
 * @param string $label Accessible label.
 * @param bool   $hidden_off Whether to submit "0" when unchecked.
 */
function qcw_admin_switch( $name, $checked, $label, $hidden_off = false ) {
	?>
	<label class="qcw_switch">
		<?php if ( $hidden_off ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
		<?php endif; ?>
		<input type="checkbox" role="switch" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>>
		<span class="qcw_switch_track" aria-hidden="true"></span>
		<span class="qcw_switch_label"><?php echo esc_html( $label ); ?></span>
	</label>
	<?php
}

/** Render the settings screen. */
function qcw_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$options  = qcw_settings();
	$channels = qcw_channels();
	$hints    = array(
		'whatsapp'  => __( 'Full number with country code, e.g. +1 702 555 0123', 'quickchat-floating-widget' ),
		'phone'     => __( 'e.g. +1 702 555 0123', 'quickchat-floating-widget' ),
		'sms'       => __( 'e.g. +1 702 555 0123', 'quickchat-floating-widget' ),
		'email'     => __( 'e.g. hello@example.com', 'quickchat-floating-widget' ),
		'messenger' => __( 'Username or m.me link', 'quickchat-floating-widget' ),
		'instagram' => __( 'Handle or instagram.com link', 'quickchat-floating-widget' ),
		'telegram'  => __( 'Username or t.me link', 'quickchat-floating-widget' ),
	);

	$live = 0;
	foreach ( $options['channels'] as $key => $channel ) {
		if ( $channel['enabled'] && ( 'form' === $key || '' !== $channel['target'] ) ) {
			++$live;
		}
	}

	$tabs = array(
		'channels' => __( 'Channels', 'quickchat-floating-widget' ),
		'design'   => __( 'Button & design', 'quickchat-floating-widget' ),
		'rules'    => __( 'Display rules', 'quickchat-floating-widget' ),
		'stats'    => __( 'Clicks', 'quickchat-floating-widget' ),
	);
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report range.
	$days = (int) ( $_GET['qcw_days'] ?? 30 );
	$days = in_array( $days, array( 7, 30, 90, 365 ), true ) ? $days : 30;
	?>
	<div class="wrap qcw_admin">
		<header class="qcw_admin_header">
			<span class="qcw_admin_logo" aria-hidden="true"><?php qcw_icon( 'chat' ); ?></span>
			<div class="qcw_admin_title">
				<h1><?php esc_html_e( 'QuickChat Widget', 'quickchat-floating-widget' ); ?></h1>
				<p>
					<?php
					printf(
						/* translators: 1: version number, 2: developer link. */
						esc_html__( 'Version %1$s · by %2$s', 'quickchat-floating-widget' ),
						esc_html( QCW_VERSION ),
						'<a href="' . esc_url( QCW_AUTHOR_URI ) . '" target="_blank" rel="noopener">' . esc_html( QCW_AUTHOR ) . '</a>'
					);
					?>
				</p>
			</div>
			<?php if ( $live ) : ?>
				<span class="qcw_status_pill qcw_is_live">
					<?php
					printf(
						/* translators: %d: number of active channels. */
						esc_html( _n( 'Live · %d channel', 'Live · %d channels', $live, 'quickchat-floating-widget' ) ),
						(int) $live
					);
					?>
				</span>
			<?php else : ?>
				<span class="qcw_status_pill"><?php esc_html_e( 'Hidden · no channels enabled', 'quickchat-floating-widget' ); ?></span>
			<?php endif; ?>
		</header>
		<hr class="wp-header-end">
		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag after the reset redirect. ?>
		<?php if ( isset( $_GET['qcw_reset'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Click counts were reset.', 'quickchat-floating-widget' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="qcw_admin_form">
			<?php settings_fields( 'qcw_settings_group' ); ?>

			<nav class="qcw_tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'quickchat-floating-widget' ); ?>" hidden>
				<?php foreach ( $tabs as $tab => $label ) : ?>
					<button type="button" role="tab" id="qcw_tab_<?php echo esc_attr( $tab ); ?>" aria-controls="qcw_panel_<?php echo esc_attr( $tab ); ?>" aria-selected="false" data-tab="<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</nav>

			<div class="qcw_admin_layout">
				<div class="qcw_admin_main">

					<section class="qcw_panel" id="qcw_panel_channels" role="tabpanel" aria-labelledby="qcw_tab_channels">
						<div class="qcw_panel_intro">
							<h2><?php esc_html_e( 'Channels', 'quickchat-floating-widget' ); ?></h2>
							<p><?php esc_html_e( 'Turn on the ways visitors can reach you. Lower display-order numbers appear first, at the top of the menu.', 'quickchat-floating-widget' ); ?></p>
						</div>

						<div class="qcw_channel_list">
							<?php foreach ( $channels as $key => $name ) : ?>
								<?php
								$entry = $options['channels'][ $key ];
								$field = 'qcw_settings[channels][' . $key . ']';
								$id    = 'qcw_channel_' . $key;
								$ready = 'form' === $key || '' !== $entry['target'];
								?>
								<div class="qcw_card qcw_channel_card<?php echo $entry['enabled'] ? ' qcw_is_on' : ''; ?>" data-channel="<?php echo esc_attr( $key ); ?>" data-name="<?php echo esc_attr( $name ); ?>">
									<div class="qcw_channel_head">
										<span class="qcw_channel_icon" aria-hidden="true"><?php qcw_icon( $key ); ?></span>
										<div class="qcw_channel_title">
											<strong><?php echo esc_html( $name ); ?></strong>
											<span class="qcw_channel_summary">
												<?php
												if ( 'form' === $key ) {
													/* translators: %s: WordPress administration email. */
													echo esc_html( sprintf( __( 'Sends to %s', 'quickchat-floating-widget' ), get_option( 'admin_email' ) ) );
												} elseif ( $ready ) {
													echo esc_html( $entry['target'] );
												} else {
													esc_html_e( 'Not set up yet', 'quickchat-floating-widget' );
												}
												?>
											</span>
										</div>
										<?php
										/* translators: %s: channel name. */
										qcw_admin_switch( $field . '[enabled]', $entry['enabled'], sprintf( __( 'Enable %s', 'quickchat-floating-widget' ), $name ) );
										?>
									</div>

									<div class="qcw_channel_body">
										<div class="qcw_fields">
											<?php if ( 'form' !== $key ) : ?>
												<p class="qcw_field qcw_field_wide">
													<label for="<?php echo esc_attr( $id . '_target' ); ?>"><?php esc_html_e( 'Destination', 'quickchat-floating-widget' ); ?></label>
													<input class="regular-text qcw_target" id="<?php echo esc_attr( $id . '_target' ); ?>" name="<?php echo esc_attr( $field . '[target]' ); ?>" value="<?php echo esc_attr( $entry['target'] ); ?>" placeholder="<?php echo esc_attr( $hints[ $key ] ); ?>" aria-describedby="<?php echo esc_attr( $id . '_hint' ); ?>" autocomplete="off">
													<span class="description" id="<?php echo esc_attr( $id . '_hint' ); ?>"><?php echo esc_html( $hints[ $key ] ); ?></span>
												</p>
											<?php else : ?>
												<p class="qcw_field qcw_field_wide description">
													<?php
													printf(
														/* translators: %s: link to General Settings. */
														esc_html__( 'Messages are emailed to the Administration Email Address. Change it under %s.', 'quickchat-floating-widget' ),
														'<a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Settings → General', 'quickchat-floating-widget' ) . '</a>'
													);
													?>
												</p>
											<?php endif; ?>
											<p class="qcw_field">
												<label for="<?php echo esc_attr( $id . '_label' ); ?>"><?php esc_html_e( 'Tooltip label', 'quickchat-floating-widget' ); ?></label>
												<input class="qcw_label" id="<?php echo esc_attr( $id . '_label' ); ?>" name="<?php echo esc_attr( $field . '[label]' ); ?>" value="<?php echo esc_attr( $entry['label'] ); ?>" placeholder="<?php echo esc_attr( $name ); ?>" maxlength="80">
											</p>
											<p class="qcw_field qcw_field_narrow">
												<label for="<?php echo esc_attr( $id . '_order' ); ?>"><?php esc_html_e( 'Display order', 'quickchat-floating-widget' ); ?></label>
												<input class="small-text qcw_order" type="number" id="<?php echo esc_attr( $id . '_order' ); ?>" name="<?php echo esc_attr( $field . '[order]' ); ?>" value="<?php echo esc_attr( $entry['order'] ); ?>" min="1" max="99">
											</p>
											<?php if ( 'whatsapp' === $key ) : ?>
												<p class="qcw_field qcw_field_wide">
													<label for="qcw_whatsapp_message"><?php esc_html_e( 'Prefilled message', 'quickchat-floating-widget' ); ?></label>
													<textarea class="large-text" id="qcw_whatsapp_message" name="qcw_settings[whatsapp_message]" rows="2" maxlength="1000" placeholder="<?php esc_attr_e( 'Optional. Hi! I have a question about…', 'quickchat-floating-widget' ); ?>"><?php echo esc_textarea( $options['whatsapp_message'] ); ?></textarea>
												</p>
											<?php endif; ?>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</section>

					<section class="qcw_panel" id="qcw_panel_design" role="tabpanel" aria-labelledby="qcw_tab_design">
						<div class="qcw_panel_intro">
							<h2><?php esc_html_e( 'Button & design', 'quickchat-floating-widget' ); ?></h2>
							<p><?php esc_html_e( 'Style the launcher button and the channel buttons. The preview updates as you go.', 'quickchat-floating-widget' ); ?></p>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Launcher button', 'quickchat-floating-widget' ); ?></h3>
							<fieldset class="qcw_row">
								<legend><?php esc_html_e( 'Icon', 'quickchat-floating-widget' ); ?></legend>
								<div class="qcw_icon_picker">
									<?php foreach ( qcw_launcher_icons() as $icon => $label ) : ?>
										<label title="<?php echo esc_attr( $label ); ?>">
											<input type="radio" name="qcw_settings[launcher_icon]" value="<?php echo esc_attr( $icon ); ?>" <?php checked( $icon, $options['launcher_icon'] ); ?>>
											<span><?php qcw_icon( $icon ); ?><span class="screen-reader-text"><?php echo esc_html( $label ); ?></span></span>
										</label>
									<?php endforeach; ?>
								</div>
							</fieldset>
							<div class="qcw_row">
								<label class="qcw_row_label" for="qcw_launcher_label"><?php esc_html_e( 'Button text', 'quickchat-floating-widget' ); ?></label>
								<div>
									<input class="regular-text" id="qcw_launcher_label" name="qcw_settings[launcher_label]" value="<?php echo esc_attr( $options['launcher_label'] ); ?>" maxlength="30" placeholder="<?php esc_attr_e( 'e.g. Need help?', 'quickchat-floating-widget' ); ?>">
									<p class="description"><?php esc_html_e( 'Optional. Adds text next to the icon and turns the button into a pill.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</div>
							<fieldset class="qcw_row">
								<legend><?php esc_html_e( 'Shape', 'quickchat-floating-widget' ); ?></legend>
								<?php qcw_admin_segmented( 'shape', $options['shape'], array( 'circle' => __( 'Round', 'quickchat-floating-widget' ), 'rounded' => __( 'Soft square', 'quickchat-floating-widget' ), 'square' => __( 'Square', 'quickchat-floating-widget' ) ) ); ?>
							</fieldset>
							<fieldset class="qcw_row">
								<legend><?php esc_html_e( 'Size', 'quickchat-floating-widget' ); ?></legend>
								<?php qcw_admin_segmented( 'size', $options['size'], array( 'small' => __( 'Small', 'quickchat-floating-widget' ), 'medium' => __( 'Medium', 'quickchat-floating-widget' ), 'large' => __( 'Large', 'quickchat-floating-widget' ) ) ); ?>
							</fieldset>
							<div class="qcw_row">
								<label class="qcw_row_label" for="qcw_animation"><?php esc_html_e( 'Attention effect', 'quickchat-floating-widget' ); ?></label>
								<div>
									<?php qcw_settings_select( 'animation', $options['animation'], array( 'none' => __( 'None', 'quickchat-floating-widget' ), 'pulse' => __( 'Pulse ring', 'quickchat-floating-widget' ), 'bounce' => __( 'Bounce', 'quickchat-floating-widget' ) ) ); ?>
									<p class="description"><?php esc_html_e( 'Plays three times when the page loads. Skipped for visitors who prefer reduced motion.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</div>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Colors', 'quickchat-floating-widget' ); ?></h3>
							<div class="qcw_row">
								<label class="qcw_row_label" for="qcw_color"><?php esc_html_e( 'Brand color', 'quickchat-floating-widget' ); ?></label>
								<div class="qcw_color_field">
									<input type="color" id="qcw_color" name="qcw_settings[color]" value="<?php echo esc_attr( $options['color'] ); ?>">
									<code class="qcw_color_value"><?php echo esc_html( $options['color'] ); ?></code>
								</div>
							</div>
							<div class="qcw_row">
								<label class="qcw_row_label" for="qcw_icon_color_mode"><?php esc_html_e( 'Icon & text color', 'quickchat-floating-widget' ); ?></label>
								<div class="qcw_color_field">
									<?php qcw_settings_select( 'icon_color_mode', '' === $options['icon_color'] ? 'auto' : 'custom', array( 'auto' => __( 'Automatic (best contrast)', 'quickchat-floating-widget' ), 'custom' => __( 'Custom', 'quickchat-floating-widget' ) ) ); ?>
									<input type="color" id="qcw_icon_color" name="qcw_settings[icon_color]" value="<?php echo esc_attr( '' !== $options['icon_color'] ? $options['icon_color'] : qcw_contrast_color( $options['color'] ) ); ?>" aria-label="<?php esc_attr_e( 'Custom icon color', 'quickchat-floating-widget' ); ?>" data-qcw-show="icon_color_mode:custom">
								</div>
							</div>
							<fieldset class="qcw_row">
								<legend><?php esc_html_e( 'Channel buttons', 'quickchat-floating-widget' ); ?></legend>
								<div><?php qcw_admin_segmented( 'channel_style', $options['channel_style'], array( 'light' => __( 'White', 'quickchat-floating-widget' ), 'real' => __( 'Real app colors', 'quickchat-floating-widget' ), 'brand' => __( 'Your brand color', 'quickchat-floating-widget' ) ) ); ?>
								<p class="description"><?php esc_html_e( 'White tints the app logos in their own colors. Real app colors fills each button with its app color; phone, SMS, email and the form get standard colors.', 'quickchat-floating-widget' ); ?></p></div>
							</fieldset>
							<div class="qcw_row">
								<span class="qcw_row_label"><?php esc_html_e( 'Shadow', 'quickchat-floating-widget' ); ?></span>
								<?php qcw_admin_switch( 'qcw_settings[shadow]', $options['shadow'], __( 'Drop shadow under buttons', 'quickchat-floating-widget' ), true ); ?>
							</div>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Position', 'quickchat-floating-widget' ); ?></h3>
							<fieldset class="qcw_row">
								<legend><?php esc_html_e( 'Corner', 'quickchat-floating-widget' ); ?></legend>
								<?php qcw_admin_segmented( 'position', $options['position'], array( 'left' => __( 'Bottom left', 'quickchat-floating-widget' ), 'right' => __( 'Bottom right', 'quickchat-floating-widget' ) ) ); ?>
							</fieldset>
							<div class="qcw_row">
								<span class="qcw_row_label"><?php esc_html_e( 'Distance from edges', 'quickchat-floating-widget' ); ?></span>
								<div class="qcw_offsets">
									<label><?php esc_html_e( 'Side', 'quickchat-floating-widget' ); ?> <input class="small-text" type="number" id="qcw_offset_x" name="qcw_settings[offset_x]" value="<?php echo esc_attr( $options['offset_x'] ); ?>" min="0" max="200"> px</label>
									<label><?php esc_html_e( 'Bottom', 'quickchat-floating-widget' ); ?> <input class="small-text" type="number" id="qcw_offset_y" name="qcw_settings[offset_y]" value="<?php echo esc_attr( $options['offset_y'] ); ?>" min="0" max="300"> px</label>
									<p class="description"><?php esc_html_e( 'Raise the button to clear cookie banners or sticky bars. Phones use 70% of these values.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</div>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Greeting', 'quickchat-floating-widget' ); ?></h3>
							<div class="qcw_row">
								<label class="qcw_row_label" for="qcw_greeting"><?php esc_html_e( 'Greeting bubble', 'quickchat-floating-widget' ); ?></label>
								<div>
									<input class="regular-text" id="qcw_greeting" name="qcw_settings[greeting]" value="<?php echo esc_attr( $options['greeting'] ); ?>" maxlength="80">
									<p class="description"><?php esc_html_e( 'Shown beside the closed button. Leave blank to remove it.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</div>
						</div>
					</section>

					<section class="qcw_panel" id="qcw_panel_rules" role="tabpanel" aria-labelledby="qcw_tab_rules">
						<div class="qcw_panel_intro">
							<h2><?php esc_html_e( 'Display rules', 'quickchat-floating-widget' ); ?></h2>
							<p><?php esc_html_e( 'Choose where and when the widget appears.', 'quickchat-floating-widget' ); ?></p>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Devices', 'quickchat-floating-widget' ); ?></h3>
							<fieldset class="qcw_row">
								<legend><?php esc_html_e( 'Show on', 'quickchat-floating-widget' ); ?></legend>
								<div>
									<?php qcw_admin_segmented( 'device', $options['device'], array( 'both' => __( 'All devices', 'quickchat-floating-widget' ), 'desktop' => __( 'Desktop only', 'quickchat-floating-widget' ), 'mobile' => __( 'Mobile only', 'quickchat-floating-widget' ) ) ); ?>
									<p class="description"><?php esc_html_e( 'Mobile means viewport widths below 768 pixels.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</fieldset>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Business hours', 'quickchat-floating-widget' ); ?></h3>
							<div class="qcw_row">
								<label class="qcw_row_label" for="qcw_schedule"><?php esc_html_e( 'Mode', 'quickchat-floating-widget' ); ?></label>
								<?php qcw_settings_select( 'schedule', $options['schedule'], array( 'off' => __( 'Always available', 'quickchat-floating-widget' ), 'hide' => __( 'Show only during business hours', 'quickchat-floating-widget' ), 'badge' => __( 'Always show with Online/Offline badge', 'quickchat-floating-widget' ) ) ); ?>
							</div>
							<div class="qcw_row" data-qcw-show="schedule:hide,badge">
								<span class="qcw_row_label"><?php esc_html_e( 'Daily hours', 'quickchat-floating-widget' ); ?></span>
								<div>
									<div class="qcw_offsets">
										<label><?php esc_html_e( 'From', 'quickchat-floating-widget' ); ?> <input type="time" name="qcw_settings[start]" value="<?php echo esc_attr( $options['start'] ); ?>"></label>
										<label><?php esc_html_e( 'To', 'quickchat-floating-widget' ); ?> <input type="time" name="qcw_settings[end]" value="<?php echo esc_attr( $options['end'] ); ?>"></label>
									</div>
									<p class="description"><?php esc_html_e( 'An earlier end time runs overnight. Matching times mean open all day.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</div>
							<div class="qcw_row" data-qcw-show="schedule:hide,badge">
								<label class="qcw_row_label" for="qcw_timezone"><?php esc_html_e( 'Timezone', 'quickchat-floating-widget' ); ?></label>
								<select id="qcw_timezone" name="qcw_settings[timezone]">
									<option value="">
										<?php
										printf(
											/* translators: %s: current site timezone. */
											esc_html__( 'Use site timezone (%s)', 'quickchat-floating-widget' ),
											esc_html( wp_timezone_string() )
										);
										?>
									</option>
									<?php foreach ( timezone_identifiers_list() as $timezone ) : ?>
										<option value="<?php echo esc_attr( $timezone ); ?>" <?php selected( $timezone, $options['timezone'] ); ?>><?php echo esc_html( str_replace( '_', ' ', $timezone ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Pages', 'quickchat-floating-widget' ); ?></h3>
							<fieldset class="qcw_row">
								<legend><?php esc_html_e( 'Targeting', 'quickchat-floating-widget' ); ?></legend>
								<?php qcw_admin_segmented( 'targeting', $options['targeting'], array( 'all' => __( 'All pages', 'quickchat-floating-widget' ), 'exclude' => __( 'All except…', 'quickchat-floating-widget' ) ) ); ?>
							</fieldset>
							<div class="qcw_row" data-qcw-show="targeting:exclude">
								<label class="qcw_row_label" for="qcw_excluded"><?php esc_html_e( 'Excluded IDs', 'quickchat-floating-widget' ); ?></label>
								<div>
									<input class="regular-text" id="qcw_excluded" name="qcw_settings[excluded]" value="<?php echo esc_attr( implode( ', ', $options['excluded'] ) ); ?>" placeholder="12, 48, 105" aria-describedby="qcw_excluded_hint">
									<p class="description" id="qcw_excluded_hint"><?php esc_html_e( 'Separate page or post IDs with commas. The ID is the number after post= in the editor URL. Archive pages always show the widget.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</div>
						</div>
					</section>

					<section class="qcw_panel" id="qcw_panel_stats" role="tabpanel" aria-labelledby="qcw_tab_stats">
						<div class="qcw_panel_intro">
							<h2><?php esc_html_e( 'Clicks', 'quickchat-floating-widget' ); ?></h2>
							<p><?php esc_html_e( 'See which contact options visitors use. Counts are anonymous daily totals; no personal data or cookies are stored.', 'quickchat-floating-widget' ); ?></p>
						</div>

						<div class="qcw_card">
							<h3><?php esc_html_e( 'Tracking', 'quickchat-floating-widget' ); ?></h3>
							<div class="qcw_row">
								<span class="qcw_row_label"><?php esc_html_e( 'On this site', 'quickchat-floating-widget' ); ?></span>
								<?php qcw_admin_switch( 'qcw_settings[track_clicks]', $options['track_clicks'], __( 'Count widget opens, channel clicks and sent messages', 'quickchat-floating-widget' ), true ); ?>
							</div>
							<div class="qcw_row">
								<span class="qcw_row_label"><?php esc_html_e( 'Google Analytics', 'quickchat-floating-widget' ); ?></span>
								<div>
									<?php qcw_admin_switch( 'qcw_settings[ga_events]', $options['ga_events'], __( 'Send events to GA4 or Google Tag Manager', 'quickchat-floating-widget' ), true ); ?>
									<p class="description"><?php esc_html_e( 'Uses the site’s existing gtag.js or dataLayer, if there is one. Events: quickchat_open, quickchat_click (with quickchat_channel) and quickchat_form_sent.', 'quickchat-floating-widget' ); ?></p>
								</div>
							</div>
						</div>

						<div class="qcw_card">
							<div class="qcw_stats_head">
								<h3><?php esc_html_e( 'Report', 'quickchat-floating-widget' ); ?></h3>
								<nav class="qcw_ranges" aria-label="<?php esc_attr_e( 'Date range', 'quickchat-floating-widget' ); ?>">
									<?php foreach ( array( 7, 30, 90, 365 ) as $range ) : ?>
										<a href="<?php echo esc_url( add_query_arg( 'qcw_days', $range, admin_url( 'options-general.php?page=qcw_settings' ) ) . '#stats' ); ?>" <?php echo $range === $days ? 'aria-current="true"' : ''; ?>>
											<?php
											/* translators: %d: number of days. */
											echo esc_html( sprintf( _n( '%d day', '%d days', $range, 'quickchat-floating-widget' ), $range ) );
											?>
										</a>
									<?php endforeach; ?>
								</nav>
							</div>
							<?php qcw_render_stats( $days ); ?>
							<p class="qcw_stats_reset">
								<button type="submit" form="qcw_reset_form" class="button-link button-link-delete"><?php esc_html_e( 'Reset all counts', 'quickchat-floating-widget' ); ?></button>
							</p>
						</div>
					</section>

					<div class="qcw_savebar">
						<?php submit_button( __( 'Save changes', 'quickchat-floating-widget' ), 'primary', 'submit', false ); ?>
						<span class="qcw_dirty" hidden><?php esc_html_e( 'You have unsaved changes', 'quickchat-floating-widget' ); ?></span>
					</div>
				</div>

				<aside class="qcw_admin_side">
					<?php qcw_render_preview( $options ); ?>
				</aside>
			</div>
		</form>
		<form id="qcw_reset_form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete all QuickChat click counts? This cannot be undone.', 'quickchat-floating-widget' ) ); ?>');">
			<input type="hidden" name="action" value="qcw_reset_stats">
			<?php wp_nonce_field( 'qcw_reset_stats' ); ?>
		</form>
	</div>
	<?php
}

/**
 * Render a live preview of the widget. admin.js keeps it in sync with the form.
 *
 * @param array $options Saved settings.
 */
function qcw_render_preview( $options ) {
	$classes   = qcw_widget_classes( $options );
	$classes[] = 'qcw_expanded';
	$order     = $options['channels'];
	$defaults  = array_flip( array_keys( qcw_channels() ) );
	uksort(
		$order,
		static function ( $first, $second ) use ( $order, $defaults ) {
			return ( $order[ $first ]['order'] <=> $order[ $second ]['order'] ) ?: $defaults[ $first ] <=> $defaults[ $second ];
		}
	);
	?>
	<div class="qcw_card qcw_preview_card">
		<div class="qcw_preview_head">
			<h2><?php esc_html_e( 'Live preview', 'quickchat-floating-widget' ); ?></h2>
			<span class="qcw_preview_hint"><?php esc_html_e( 'Click the button to open or close', 'quickchat-floating-widget' ); ?></span>
		</div>
		<div class="qcw_preview_stage" aria-hidden="true">
			<div class="qcw_preview_page">
				<span></span><span></span><span></span><span></span><span></span>
			</div>
			<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( qcw_widget_style( $options ) ); ?>" data-preview>
				<button type="button" class="qcw_control qcw_launcher" tabindex="-1">
					<span class="qcw_launcher_idle">
						<?php foreach ( array_keys( qcw_launcher_icons() ) as $icon ) : ?>
							<span class="qcw_preview_icon" data-icon="<?php echo esc_attr( $icon ); ?>"<?php echo $icon === $options['launcher_icon'] ? '' : ' hidden'; ?>><?php qcw_icon( $icon ); ?></span>
						<?php endforeach; ?>
						<span class="qcw_launcher_text"<?php echo '' === $options['launcher_label'] ? ' hidden' : ''; ?>><?php echo esc_html( $options['launcher_label'] ); ?></span>
					</span>
					<span class="qcw_launcher_close"><?php qcw_icon( 'close' ); ?></span>
				</button>
				<div class="qcw_bubble">
					<span class="qcw_greeting"<?php echo '' === $options['greeting'] ? ' hidden' : ''; ?>><?php echo esc_html( $options['greeting'] ); ?></span>
					<span class="qcw_badge qcw_online"<?php echo 'badge' === $options['schedule'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Online', 'quickchat-floating-widget' ); ?></span>
				</div>
				<ul class="qcw_menu">
					<?php foreach ( $order as $key => $channel ) : ?>
						<li data-channel="<?php echo esc_attr( $key ); ?>"<?php echo $channel['enabled'] ? '' : ' hidden'; ?>>
							<span class="qcw_control qcw_channel qcw_ch_<?php echo esc_attr( $key ); ?>">
								<?php qcw_icon( $key ); ?>
								<span class="qcw_tooltip"><?php echo esc_html( '' !== $channel['label'] ? $channel['label'] : qcw_channels()[ $key ] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<p class="qcw_preview_empty"<?php echo array_filter( array_column( $options['channels'], 'enabled' ) ) ? ' hidden' : ''; ?>><?php esc_html_e( 'Enable a channel to see it here.', 'quickchat-floating-widget' ); ?></p>
		</div>
	</div>

	<div class="qcw_card qcw_credit_card">
		<span class="qcw_credit_avatar" aria-hidden="true">YB</span>
		<div>
			<strong><?php esc_html_e( 'Made by', 'quickchat-floating-widget' ); ?> <?php echo esc_html( QCW_AUTHOR ); ?></strong>
			<p>
				<a href="<?php echo esc_url( QCW_AUTHOR_URI . '/quickchat-floating-widget' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Project on GitHub', 'quickchat-floating-widget' ); ?></a>
				·
				<a href="<?php echo esc_url( QCW_AUTHOR_URI . '/quickchat-floating-widget/issues' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Report an issue', 'quickchat-floating-widget' ); ?></a>
			</p>
		</div>
	</div>
	<?php
}
