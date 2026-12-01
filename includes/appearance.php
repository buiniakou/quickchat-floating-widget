<?php
/**
 * Button appearance shared by the frontend widget and the settings preview.
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pick black or white based on the button color's relative luminance.
 *
 * @param string $color Sanitized six-digit HEX color.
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

/**
 * CSS classes for the widget container.
 *
 * @param array $config Normalized settings.
 * @return string[]
 */
function qcw_widget_classes( $config ) {
	$classes = array(
		'qcw_widget',
		'qcw_' . $config['position'],
		'qcw_' . $config['size'],
		'qcw_shape_' . $config['shape'],
		'qcw_anim_' . $config['animation'],
	);

	if ( 'none' !== $config['animation'] ) {
		$classes[] = 'qcw_animate';
	}
	if ( '' !== $config['launcher_label'] ) {
		$classes[] = 'qcw_has_label';
	}
	if ( 'brand' === $config['channel_style'] ) {
		$classes[] = 'qcw_channels_brand';
	}
	if ( ! $config['shadow'] ) {
		$classes[] = 'qcw_flat';
	}

	return $classes;
}

/**
 * Inline CSS custom properties for colors and offsets. All values are validated.
 *
 * @param array $config Normalized settings.
 * @return string
 */
function qcw_widget_style( $config ) {
	$contrast = '' !== $config['icon_color'] ? $config['icon_color'] : qcw_contrast_color( $config['color'] );

	return sprintf(
		'--qcw_brand:%s;--qcw_contrast:%s;--qcw_offset_x:%dpx;--qcw_offset_y:%dpx',
		$config['color'],
		$contrast,
		$config['offset_x'],
		$config['offset_y']
	);
}
