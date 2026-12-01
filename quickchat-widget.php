<?php
/**
 * Plugin Name: QuickChat Floating Widget
 * Description: A lightweight floating contact menu with selectable channels, a contact form and business hours.
 * Version: 1.0.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Text Domain: quickchat-floating-widget
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

define( 'QCW_VERSION', '1.0.0' );
define( 'QCW_FILE', __FILE__ );

require_once __DIR__ . '/includes/settings.php';

if ( wp_doing_ajax() ) {
	require_once __DIR__ . '/includes/contact.php';
} elseif ( is_admin() ) {
	require_once __DIR__ . '/admin/settings-page.php';
} else {
	require_once __DIR__ . '/includes/widget.php';
}
