<?php

/**
 * GoogleTagManager package helper functions.
 *
 * Global helper functions for the GoogleTagManager package.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

use ArtisanPackUI\GoogleTagManager\GoogleTagManager;

if ( ! function_exists( 'googleTagManager' ) ) {
    /**
     * Get the GoogleTagManager instance.
     *
     * @since 1.0.0
     *
     * @return GoogleTagManager
     */
    function googleTagManager(): GoogleTagManager
    {
        return app( 'google-tag-manager' );
    }
}

// Add your custom helper functions below
