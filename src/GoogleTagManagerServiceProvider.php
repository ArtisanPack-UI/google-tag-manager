<?php

/**
 * GoogleTagManager service provider.
 *
 * Bootstraps the Google Tag Manager package by registering the
 * container binding for the main class. Relies on the shared google
 * base package for OAuth2, token, and scope services.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @author     Jacob Martella <me@jacobmartella.com>
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager;

use Illuminate\Support\ServiceProvider;

/**
 * Service provider for the GoogleTagManager package.
 *
 * Binds the main GoogleTagManager class and boots the GTM container
 * management surface. Add configuration publishing, migrations,
 * routes, and Livewire component registration here as the package
 * grows.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */
class GoogleTagManagerServiceProvider extends ServiceProvider
{
    /**
     * Registers any application services.
     *
     * Binds the GoogleTagManager class as a singleton in the
     * container.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->singleton( 'google-tag-manager', function ( $app ) {
            return new GoogleTagManager();
        } );
    }

    /**
     * Bootstraps any application services.
     *
     * Add package bootstrapping here such as:
     * - Configuration publishing: $this->publishes([...])
     * - Migration loading: $this->loadMigrationsFrom(...)
     * - Route loading: $this->loadRoutesFrom(...)
     * - Livewire component registration
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function boot(): void
    {
        // Add your package bootstrapping here
    }
}
