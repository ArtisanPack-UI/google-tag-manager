<?php

/**
 * Emits the `window.__apGtmRoutes` global consumed by the shipped
 * React/Vue clients.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Support;

use Illuminate\Support\Facades\Route;

/**
 * Renders a `<script>` tag that exposes the package's named-route URLs
 * to the browser so the React and Vue components stay in sync with the
 * host app's configured route prefix.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class RouteScript
{
    public static function render(): string
    {
        $routes = [
            'containerOverview' => self::url( 'google-tag-manager.container-overview' ),
            'tags'              => self::url( 'google-tag-manager.tags' ),
        ];

        $json = json_encode(
            array_filter( $routes, static fn ( ?string $url ): bool => null !== $url ),
            JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        return sprintf( '<script>window.__apGtmRoutes=%s;</script>', $json );
    }

    protected static function url( string $name ): ?string
    {
        if ( ! Route::has( $name ) ) {
            return null;
        }

        return route( $name, [], false );
    }
}
