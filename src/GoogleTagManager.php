<?php

/**
 * Main GoogleTagManager class.
 *
 * Entry point for Google Tag Manager container management and UI.
 * Uses the shared google base package for OAuth2 and token
 * management. Accessed via the `googleTagManager()` helper function
 * or the GoogleTagManager facade.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager;

use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Snippet\SnippetRenderer;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;

/**
 * Convenience aggregator for the GoogleTagManager services.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class GoogleTagManager
{
    public function __construct(
        protected SnippetRenderer $snippet,
        protected ?TagManagerClient $client = null,
    ) {
    }

    /**
     * The snippet renderer. Always available — the snippet installer
     * works without the base package.
     *
     * @since 1.0.0
     */
    public function snippet(): SnippetRenderer
    {
        return $this->snippet;
    }

    /**
     * The Tag Manager API client. Available only when the base google
     * package is installed; otherwise returns null so callers can
     * feature-detect rather than catching an exception.
     *
     * @since 1.0.0
     */
    public function client(): ?TagManagerClient
    {
        if ( ! $this->hasApi() ) {
            return null;
        }

        return $this->client;
    }

    /**
     * Whether the server-side API surface is usable in the current
     * environment.
     *
     * @since 1.0.0
     */
    public function hasApi(): bool
    {
        return null !== $this->client && BaseInstalled::check();
    }
}
