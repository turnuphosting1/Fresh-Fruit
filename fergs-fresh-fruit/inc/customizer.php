<?php
/**
 * Customizer options: contact details and the hero / announcement copy.
 *
 * @package Fergs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register theme options.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function fergs_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'fergs_details', array(
		'title'       => __( 'Ferg’s details', 'fergs' ),
		'description' => __( 'Phone, WhatsApp, email, the announcement bar and the home hero.', 'fergs' ),
		'priority'    => 30,
	) );

	$fields = array(
		'phone'        => array( __( 'Phone number', 'fergs' ), 'text', 'sanitize_text_field' ),
		'whatsapp'     => array( __( 'WhatsApp number (digits only, e.g. 233544280950)', 'fergs' ), 'text', 'sanitize_text_field' ),
		'email'        => array( __( 'Email address', 'fergs' ), 'email', 'sanitize_email' ),
		'announcement' => array( __( 'Announcement bar text', 'fergs' ), 'text', 'sanitize_text_field' ),
		'hero_eyebrow' => array( __( 'Hero eyebrow', 'fergs' ), 'text', 'sanitize_text_field' ),
		'hero_title'   => array( __( 'Hero headline (basic HTML allowed)', 'fergs' ), 'textarea', 'wp_kses_post' ),
		'hero_lead'    => array( __( 'Hero paragraph', 'fergs' ), 'textarea', 'sanitize_textarea_field' ),
		'footer_blurb' => array( __( 'Footer blurb', 'fergs' ), 'text', 'sanitize_text_field' ),
	);

	foreach ( $fields as $key => $conf ) {
		$wp_customize->add_setting( 'fergs_' . $key, array(
			'default'           => fergs_option( $key ),
			'sanitize_callback' => $conf[2],
		) );
		$wp_customize->add_control( 'fergs_' . $key, array(
			'label'   => $conf[0],
			'section' => 'fergs_details',
			'type'    => $conf[1],
		) );
	}
}
add_action( 'customize_register', 'fergs_customize_register' );
