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
use ArtisanPackUI\GoogleTagManager\Snippet\SnippetRenderer;

if ( ! function_exists( 'googleTagManager' ) ) {
    /**
     * Get the GoogleTagManager instance.
     *
     * @since 1.0.0
     */
    function googleTagManager(): GoogleTagManager
    {
        return app( 'google-tag-manager' );
    }
}

if ( ! function_exists( 'gtmSnippet' ) ) {
    /**
     * Render the full GTM snippet (head `<script>` + body `<noscript>`)
     * as a string.
     *
     * Convenience wrapper around the `@gtmSnippet` Blade directive for
     * codepaths that need the snippet outside a Blade template.
     *
     * @since 1.0.0
     */
    function gtmSnippet(): string
    {
        return app( SnippetRenderer::class )->render();
    }
}
