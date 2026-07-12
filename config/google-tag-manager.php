<?php

/**
 * GoogleTagManager package configuration.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

return [

    /*
    |--------------------------------------------------------------------------
    | Snippet installer
    |--------------------------------------------------------------------------
    |
    | The GTM container ID (e.g. "GTM-XXXXXXX") the snippet installer emits.
    | When enabled is false or the container ID is missing, the `@gtmSnippet`
    | Blade directive and the React/Vue components render nothing so callers
    | can drop them into every layout without conditional wrappers.
    |
    */

    'snippet' => [

        'enabled'      => true,
        'container_id' => env( 'GTM_CONTAINER_ID' ),

    ],

    /*
    |--------------------------------------------------------------------------
    | Server-side API (Tag Manager API)
    |--------------------------------------------------------------------------
    |
    | Talks to the Tag Manager API using the OAuth token held by the base
    | google package. Requires `artisanpack-ui/google` to be installed.
    |
    */

    'api' => [

        // Base URL for the Tag Manager API. Version 2 lives under
        // /tagmanager/v2 with no environment prefix.
        'base_url' => 'https://www.googleapis.com/tagmanager/v2',

        // Request timeout in seconds for API calls.
        'timeout' => 30,

        // How long (in seconds) to cache API responses. Set to 0 to
        // disable caching.
        'cache_ttl' => 300,

    ],

    /*
    |--------------------------------------------------------------------------
    | OAuth scopes
    |--------------------------------------------------------------------------
    |
    | The Google OAuth scopes this package requires. Contributed to the
    | shared google base package's ScopeRegistry via the `ap.google.scopes`
    | filter hook so consent covers Tag Manager alongside every other
    | Google service the app uses.
    |
    | v1 is read-only. Upgrade to `edit.containers`/`publish` in a later
    | release if write features are added.
    |
    */

    'scopes' => [
        'https://www.googleapis.com/auth/tagmanager.readonly',
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP routes
    |--------------------------------------------------------------------------
    |
    | Configures the endpoints that back the React and Vue components. When
    | 'enabled' is false the routes are not registered, which is the correct
    | choice for headless / API-only apps.
    |
    */

    'routes' => [

        'enabled'    => true,
        'prefix'     => 'google-tag-manager',
        'middleware' => [ 'web', 'auth' ],

    ],

];
