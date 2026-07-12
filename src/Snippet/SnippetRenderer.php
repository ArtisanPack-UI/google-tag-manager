<?php

/**
 * Client-side Google Tag Manager snippet renderer.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Snippet;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Emits the standard Google Tag Manager `<script>` head snippet and
 * `<noscript>` body fallback for a configured container ID.
 *
 * Rendering is a no-op when the snippet is disabled or no container ID
 * is configured; callers can safely place `@gtmSnippet` on every page
 * without conditional wrappers.
 *
 * @since 1.0.0
 */
class SnippetRenderer
{
    public function __construct(
        protected ConfigRepository $config,
    ) {
    }

    /**
     * Whether the snippet is enabled and has a container ID.
     *
     * @since 1.0.0
     */
    public function isConfigured(): bool
    {
        if ( ! (bool) $this->config->get( 'google-tag-manager.snippet.enabled', true ) ) {
            return false;
        }

        return null !== $this->containerId();
    }

    /**
     * The configured GTM container ID (e.g. "GTM-XXXXXXX"), or null.
     *
     * @since 1.0.0
     */
    public function containerId(): ?string
    {
        $id = $this->config->get( 'google-tag-manager.snippet.container_id' );

        if ( null === $id || '' === $id ) {
            return null;
        }

        return (string) $id;
    }

    /**
     * Render the combined head `<script>` and body `<noscript>` markup.
     *
     * Returns an empty string when the snippet is not configured, so the
     * `@gtmSnippet` directive is safe to include unconditionally in
     * layouts.
     *
     * @since 1.0.0
     */
    public function render(): string
    {
        if ( ! $this->isConfigured() ) {
            return '';
        }

        return $this->renderHead() . "\n" . $this->renderBody();
    }

    /**
     * Render just the head `<script>` block. Meant for the closing `</head>`.
     *
     * @since 1.0.0
     */
    public function renderHead(): string
    {
        if ( ! $this->isConfigured() ) {
            return '';
        }

        $id = $this->escapeForJs( (string) $this->containerId() );

        return <<<HTML
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$id}');</script>
<!-- End Google Tag Manager -->
HTML;
    }

    /**
     * Render just the body `<noscript>` fallback. Meant for the opening `<body>`.
     *
     * @since 1.0.0
     */
    public function renderBody(): string
    {
        if ( ! $this->isConfigured() ) {
            return '';
        }

        $id = $this->escapeForHtml( (string) $this->containerId() );

        return <<<HTML
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$id}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
HTML;
    }

    /**
     * Escape a value for interpolation inside a JavaScript string
     * literal.
     *
     * @since 1.0.0
     */
    protected function escapeForJs( string $value ): string
    {
        return str_replace(
            [ '\\', "'", '"', "\n", "\r", '<', '>' ],
            [ '\\\\', "\\'", '\\"', '\\n', '\\r', '\\u003C', '\\u003E' ],
            $value,
        );
    }

    /**
     * Escape a value for interpolation inside an HTML attribute or URL
     * query segment.
     *
     * @since 1.0.0
     */
    protected function escapeForHtml( string $value ): string
    {
        return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }
}
