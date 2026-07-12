<?php

/**
 * Shared request pipeline for the Tag Manager JSON controllers.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Http\Controllers\Concerns;

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Exceptions\BaseNotInstalledException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Provides the shared request pipeline (base check → auth → connection
 * resolution → API-exception mapping) used by every Tag Manager JSON
 * controller. Concrete controllers just call {@see handleRequest()} with
 * a closure that maps a connected {@see GoogleConnection} to the JSON
 * body.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
trait HandlesTagManagerRequests
{
    /**
     * @param  Closure(GoogleConnection): (array<string, mixed>|JsonResponse)  $handler
     */
    protected function handleRequest( Request $request, string $baseMissingMessage, Closure $handler ): JsonResponse
    {
        if ( ! BaseInstalled::check() ) {
            return $this->baseNotInstalled( $baseMissingMessage );
        }

        $user = $request->user();

        if ( null === $user ) {
            return response()->json( [
                'error'   => 'unauthenticated',
                'message' => __( 'Sign in to view Tag Manager data.' ),
            ], 401 );
        }

        $connection = app( GoogleConnectionResolver::class )->forUser( $user );

        if ( null === $connection ) {
            return response()->json( [
                'error'   => 'not_connected',
                'message' => __( 'Connect a Google account to view Tag Manager data.' ),
            ], 409 );
        }

        try {
            $result = $handler( $connection );

            return $result instanceof JsonResponse ? $result : response()->json( $result );
        } catch ( BaseNotInstalledException $e ) {
            return $this->baseNotInstalled( $e->getMessage() );
        } catch ( ApiException $e ) {
            return response()->json( [
                'error'   => 'api_error',
                'message' => $e->getMessage(),
            ], 502 );
        }
    }

    protected function stringParam( Request $request, string $key ): string
    {
        $raw = $request->query( $key );

        return is_scalar( $raw ) ? trim( (string) $raw ) : '';
    }

    protected function invalidRequest( string $message ): JsonResponse
    {
        return response()->json( [
            'error'   => 'invalid_request',
            'message' => $message,
        ], 422 );
    }

    protected function baseNotInstalled( string $message ): JsonResponse
    {
        return response()->json( [
            'error'         => 'base_not_installed',
            'message'       => $message,
            'baseInstalled' => false,
        ], 501 );
    }
}
