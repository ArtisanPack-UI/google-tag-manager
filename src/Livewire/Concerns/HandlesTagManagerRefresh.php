<?php

/**
 * Shared refresh orchestration for the Tag Manager Livewire components.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Livewire\Concerns;

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Exceptions\BaseNotInstalledException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Closure;
use Throwable;

/**
 * Provides the base-check → connection-resolve → try/catch → apply
 * pipeline shared by every Tag Manager Livewire component.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
trait HandlesTagManagerRefresh
{
    /**
     * Run the refresh pipeline. The closure receives the resolved
     * connection and returns whatever DTO {@see $apply} expects.
     *
     * @template T
     *
     * @param  Closure(GoogleConnection): T  $fetch
     * @param  Closure(T): void              $apply
     */
    protected function runRefresh( Closure $fetch, Closure $apply ): void
    {
        $this->errorMessage = null;

        if ( ! BaseInstalled::check() ) {
            $this->baseInstalled = false;

            return;
        }

        try {
            $connection = $this->resolveConnection();

            if ( null === $connection ) {
                $this->errorMessage = __( 'Connect a Google account to view Tag Manager data.' );

                return;
            }

            $apply( $fetch( $connection ) );
        } catch ( BaseNotInstalledException ) {
            $this->baseInstalled = false;
        } catch ( ApiException $e ) {
            $this->errorMessage = $e->getMessage();
        } catch ( Throwable $e ) {
            $this->errorMessage = __( 'Could not load Tag Manager data: :message', [ 'message' => $e->getMessage() ] );
        }
    }

    protected function resolveConnection(): ?GoogleConnection
    {
        return app( GoogleConnectionResolver::class )->forUser( auth()->user() );
    }
}
