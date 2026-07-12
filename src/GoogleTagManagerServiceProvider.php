<?php

/**
 * GoogleTagManager service provider.
 *
 * Bootstraps the Google Tag Manager package: registers the shared
 * TagManagerClient, contributes required OAuth scopes to the shared
 * google base package, registers Livewire components, wires the
 * `@gtmSnippet` Blade directive, and loads the HTTP routes that back
 * the React and Vue components.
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

use ArtisanPackUI\Google\Tokens\TokenManager;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Livewire\ContainerOverview;
use ArtisanPackUI\GoogleTagManager\Livewire\TagList;
use ArtisanPackUI\GoogleTagManager\Snippet\SnippetRenderer;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider for the GoogleTagManager package.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class GoogleTagManagerServiceProvider extends ServiceProvider
{
    /**
     * @since 1.0.0
     */
    public function register(): void
    {
        $this->mergeConfigFrom( __DIR__ . '/../config/google-tag-manager.php', 'google-tag-manager' );

        $this->app->singleton(
            GoogleConnectionResolver::class,
            fn (): GoogleConnectionResolver => new GoogleConnectionResolver(),
        );

        $this->app->singleton( SnippetRenderer::class, fn ( Application $app ): SnippetRenderer => new SnippetRenderer(
            $app[ 'config' ],
        ) );

        $this->app->singleton( TagManagerClient::class, fn ( Application $app ): TagManagerClient => new TagManagerClient(
            $app[ 'config' ],
            $app->make( HttpFactory::class ),
            BaseInstalled::check() ? $app->make( TokenManager::class ) : null,
            $app->make( 'cache.store' ),
        ) );

        $this->app->singleton( 'google-tag-manager', function ( Application $app ): GoogleTagManager {
            return new GoogleTagManager(
                $app->make( SnippetRenderer::class ),
                BaseInstalled::check() ? $app->make( TagManagerClient::class ) : null,
            );
        } );
    }

    /**
     * @since 1.0.0
     */
    public function boot(): void
    {
        $this->publishes( [
            __DIR__ . '/../config/google-tag-manager.php' => config_path( 'google-tag-manager.php' ),
        ], 'google-tag-manager-config' );

        $this->publishes( [
            __DIR__ . '/../resources/views' => resource_path( 'views/vendor/google-tag-manager' ),
        ], 'google-tag-manager-views' );

        $this->publishes( [
            __DIR__ . '/../resources/js' => resource_path( 'js/vendor/google-tag-manager' ),
        ], 'google-tag-manager-js' );

        $this->loadViewsFrom( __DIR__ . '/../resources/views', 'google-tag-manager' );

        $this->registerBladeDirectives();
        $this->registerRoutes();
        $this->registerGoogleScopeHook();
        $this->registerLivewireComponents();
        $this->registerCmsFrameworkWidgets();
    }

    /**
     * Register the `@gtmSnippet` Blade directive. Standalone — no
     * dependency on the base google package.
     *
     * Emits both the head `<script>` block and the body `<noscript>`
     * fallback. Templates that need to split the two across `<head>`
     * and the top of `<body>` (recommended by Google for higher tag
     * fidelity) can call `@gtmSnippetHead` and `@gtmSnippetBody`
     * directly.
     *
     * @since 1.0.0
     */
    protected function registerBladeDirectives(): void
    {
        Blade::directive( 'gtmSnippet', static function (): string {
            return '<?php echo app( \\ArtisanPackUI\\GoogleTagManager\\Snippet\\SnippetRenderer::class )->render(); ?>';
        } );

        Blade::directive( 'gtmSnippetHead', static function (): string {
            return '<?php echo app( \\ArtisanPackUI\\GoogleTagManager\\Snippet\\SnippetRenderer::class )->renderHead(); ?>';
        } );

        Blade::directive( 'gtmSnippetBody', static function (): string {
            return '<?php echo app( \\ArtisanPackUI\\GoogleTagManager\\Snippet\\SnippetRenderer::class )->renderBody(); ?>';
        } );

        // Publishes named-route URLs to the browser as `window.__apGtmRoutes`
        // so the shipped React/Vue clients resolve the correct paths when a
        // host overrides `google-tag-manager.routes.prefix`.
        Blade::directive( 'gtmRoutes', static function (): string {
            return '<?php echo \\ArtisanPackUI\\GoogleTagManager\\Support\\RouteScript::render(); ?>';
        } );
    }

    /**
     * Load the HTTP routes when the base is installed. The routes hit
     * the GoogleConnection model so we cannot register them without
     * the base package on the autoloader.
     *
     * @since 1.0.0
     */
    protected function registerRoutes(): void
    {
        if ( ! BaseInstalled::check() ) {
            return;
        }

        if ( false === (bool) $this->app[ 'config' ]->get( 'google-tag-manager.routes.enabled', true ) ) {
            return;
        }

        Route::group( [
            'prefix'     => (string) $this->app[ 'config' ]->get( 'google-tag-manager.routes.prefix', 'google-tag-manager' ),
            'middleware' => (array) $this->app[ 'config' ]->get( 'google-tag-manager.routes.middleware', [ 'web', 'auth' ] ),
        ], function (): void {
            $this->loadRoutesFrom( __DIR__ . '/../routes/web.php' );
        } );
    }

    /**
     * Contribute the tagmanager.readonly scope to the base google
     * package's ScopeRegistry via the `ap.google.scopes` filter hook so
     * the single-consent screen covers Tag Manager alongside every
     * other Google service.
     *
     * Skips silently if the hooks helpers or the base package are
     * missing — the package still boots on hosts without them.
     *
     * @since 1.0.0
     */
    protected function registerGoogleScopeHook(): void
    {
        if ( ! BaseInstalled::check() ) {
            return;
        }

        if ( ! function_exists( 'addFilter' ) ) {
            return;
        }

        $config = $this->app[ 'config' ];

        addFilter( 'ap.google.scopes', static function ( array $scopes ) use ( $config ): array {
            $ours = (array) $config->get( 'google-tag-manager.scopes', [] );

            return array_values( array_unique( array_merge( $scopes, array_map( 'strval', $ours ) ) ) );
        } );
    }

    /**
     * Register Livewire components when Livewire is installed. Livewire
     * is an optional peer — apps without it can still use the Blade
     * directive and the React/Vue components without penalty.
     *
     * @since 1.0.0
     */
    protected function registerLivewireComponents(): void
    {
        if ( ! class_exists( \Livewire\Livewire::class ) ) {
            return;
        }

        \Livewire\Livewire::component(
            'google-tag-manager::container-overview',
            ContainerOverview::class,
        );

        \Livewire\Livewire::component(
            'google-tag-manager::tag-list',
            TagList::class,
        );
    }

    /**
     * Register the two Livewire components as CMS-framework admin
     * dashboard widgets when the CMS framework is installed.
     *
     * The wrapper classes extend the Livewire components and add the
     * `AdminWidgetInterface` contract, so instantiating them via the
     * AdminWidgetManager renders the same UI as
     * `<livewire:google-tag-manager::container-overview />`.
     *
     * Skips silently when either the CMS framework or Livewire itself
     * is missing — the wrappers only make sense with both present.
     *
     * @since 1.0.0
     */
    protected function registerCmsFrameworkWidgets(): void
    {
        if ( ! interface_exists( \ArtisanPackUI\CMSFramework\Modules\AdminWidgets\Contracts\AdminWidgetInterface::class ) ) {
            return;
        }

        if ( ! class_exists( \ArtisanPackUI\CMSFramework\Modules\AdminWidgets\Services\AdminWidgetManager::class ) ) {
            return;
        }

        if ( ! class_exists( \Livewire\Livewire::class ) ) {
            return;
        }

        $this->app->booted( function (): void {
            if ( ! $this->app->bound( \ArtisanPackUI\CMSFramework\Modules\AdminWidgets\Services\AdminWidgetManager::class ) ) {
                return;
            }

            $manager = $this->app->make( \ArtisanPackUI\CMSFramework\Modules\AdminWidgets\Services\AdminWidgetManager::class );
            $manager->register( 'google-tag-manager-container-overview', CmsFramework\ContainerOverviewWidget::class );
            $manager->register( 'google-tag-manager-tag-list', CmsFramework\TagListWidget::class );

            \Livewire\Livewire::component(
                'google-tag-manager::cms-container-overview-widget',
                CmsFramework\ContainerOverviewWidget::class,
            );
            \Livewire\Livewire::component(
                'google-tag-manager::cms-tag-list-widget',
                CmsFramework\TagListWidget::class,
            );
        } );
    }
}
