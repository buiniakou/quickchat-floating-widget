<?php
/**
 * Inline contact icons. Shapes are static and contain no user-provided values.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print an icon from the built-in set.
 *
 * @param string $key Icon identifier.
 */
function qcw_icon( $key ) {
	$shapes = array(
		'chat'      => '<path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l1.4-3.1A7.5 7.5 0 1 1 20 11.5Z"/><path d="M9 11.5h7m-7 3h4"/>',
		'chat_dots' => '<path d="M4 6a2.5 2.5 0 0 1 2.5-2.5h11A2.5 2.5 0 0 1 20 6v8a2.5 2.5 0 0 1-2.5 2.5H11l-5 4v-4h.5A2.5 2.5 0 0 1 4 14Z"/><circle cx="8.5" cy="10" r="1.1" fill="currentColor" stroke="none"/><circle cx="12" cy="10" r="1.1" fill="currentColor" stroke="none"/><circle cx="15.5" cy="10" r="1.1" fill="currentColor" stroke="none"/>',
		'headset'   => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/><path d="M19 19a3 3 0 0 1-3 3h-3"/>',
		'help'      => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6"/><circle cx="12" cy="17" r="1" fill="currentColor" stroke="none"/>',
		'close'     =>'<path d="m6 6 12 12M18 6 6 18"/>',
		'whatsapp'  => '<path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.5l-4.4 1.2 1.2-4.2a8.5 8.5 0 1 1 15.8-4.5Z"/><path d="M9 7.7c-1 0-1.8 1.2-1.4 2.4.7 2.4 3.3 5 5.8 5.8 1.3.4 2.6-.3 2.6-1.4l-2.8-1.4-.9 1a7.2 7.2 0 0 1-2.9-2.8l1-1L9 7.7Z" fill="currentColor" stroke="none"/>',
		'phone'     => '<path d="M7.3 3.7H5.4a2 2 0 0 0-2 2.2 16.6 16.6 0 0 0 14.7 14.7 2 2 0 0 0 2.2-2v-1.9l-4.7-2.1-1.4 1.4a13.1 13.1 0 0 1-6.2-6.2l1.4-1.4-2.1-4.7Z"/>',
		'sms'       => '<path d="M5 4h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-1-2V6a2 2 0 0 1 2-2Z"/><path d="M7 9h10M7 12.5h7"/>',
		'email'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
		'messenger' => '<path d="M21 11.5c0 4.4-4 8-9 8a10.4 10.4 0 0 1-2.5-.3L6 21v-3.6a7.5 7.5 0 0 1-3-5.9c0-4.4 4-8 9-8s9 3.6 9 8Z"/><path d="m6.7 14 4-4.6 2.7 2.1 3.9-2.1-4 4.7-2.7-2.1L6.7 14Z" fill="currentColor" stroke="none"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
		'telegram'  => '<path d="m3 10 17.5-6.7-3.3 16.8-5.6-4.4-3 2.8.7-5.2L17 6.8l-9.4 5.1L3 10Z"/>',
		'form'      => '<path d="M11 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6M8 17h6"/><path d="m11 13 1-3 6.5-6.5 2 2L14 12l-3 1Z"/>',
	);

	if ( isset( $shapes[ $key ] ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built-in, static SVG fragments.
		echo '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $shapes[ $key ] . '</svg>';
	}
}
