<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Safe TGMPA loader and config for Agenix
 * Expects TGMPA class file at: inc/demo-importer/vendor/tgmpa/class-tgm-plugin-activation.php
 */

$tgmpa_file = AGENIX_DI_PATH . 'vendor/tgmpa/class-tgm-plugin-activation.php';

// Try to load TGMPA; if missing, log and bail gracefully.
if ( file_exists( $tgmpa_file ) ) {
    require_once $tgmpa_file;
} else {
    // Helpful debug message for local development
    error_log( 'Agenix: TGMPA file not found at ' . $tgmpa_file );
    return;
}

// Register recommended plugins
add_action( 'tgmpa_register', function() {
    $plugins = array(
        array(
            'name'     => 'Elementor',
            'slug'     => 'elementor',
            'required' => false,
        ),
        array(
            'name'     => 'Contact Form 7',
            'slug'     => 'contact-form-7',
            'required' => false,
        ),
        array(
			'name'               => 'Agenix Addons', // The plugin name.
			'slug'               => 'agenix-addons', // The plugin slug (typically the folder name).
			'source'             => get_stylesheet_directory() . '/lib/plugins/agenix-addons.zip', // The plugin source.
			'required'           => true, // If false, the plugin is only 'recommended' instead of required.
			'version'            => '1.0.0', // E.g. 1.0.0. If set, the active plugin must be this version or higher. If the plugin version is higher than the plugin version installed, the user will be notified to update the plugin.
			'force_activation'   => false, // If true, plugin is activated upon theme activation and cannot be deactivated until theme switch.
			'force_deactivation' => false, // If true, plugin is deactivated upon theme switch, useful for theme-specific plugins.
			'external_url'       => '', // If set, overrides default API URL and points to an external URL.
			'is_callable'        => '', // If set, this callable will be be checked for availability to determine if a plugin is active.
		),
    );

    $config = array(
        'id'           => 'agenix-di',
        // Use themes.php so the TGMPA page appears under Appearance → Install Plugins
        'parent_slug'  => 'themes.php',
        'menu'         => 'tgmpa-install-plugins',
        'capability'   => 'manage_options',
        'has_notices'  => true,
        'dismissable'  => true,
    );

    tgmpa( $plugins, $config );
});
