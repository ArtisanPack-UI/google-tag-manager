<?php

/**
 * HTTP controller powering the React and Vue container overview.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Http\Controllers;

use ArtisanPackUI\GoogleTagManager\Api\ContainerOverviewFetcher;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Exceptions\BaseNotInstalledException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns the container overview payload the React and Vue components
 * render.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class ContainerOverviewController
{
    public function __invoke( Request $request ): JsonResponse
    {
        if ( ! BaseInstalled::check() ) {
            return response()->json( [
                'error'         => 'base_not_installed',
                'message'       => __( 'The Tag Manager container overview requires the artisanpack-ui/google base package.' ),
                'baseInstalled' => false,
            ], 501 );
        }

        $user = $request->user();

        if ( null === $user ) {
            return response()->json( [
                'error'   => 'unauthenticated',
                'message' => __( 'Sign in to view Tag Manager data.' ),
            ], 401 );
        }

        $accountId   = $this->stringParam( $request, 'account_id' );
        $containerId = $this->stringParam( $request, 'container_id' );
        $workspaceId = $this->stringParam( $request, 'workspace_id' );

        if ( '' === $accountId || '' === $containerId ) {
            return response()->json( [
                'error'   => 'invalid_request',
                'message' => __( 'account_id and container_id are required.' ),
            ], 422 );
        }

        $connection = app( GoogleConnectionResolver::class )->forUser( $user );

        if ( null === $connection ) {
            return response()->json( [
                'error'   => 'not_connected',
                'message' => __( 'Connect a Google account to view Tag Manager data.' ),
            ], 409 );
        }

        try {
            /** @var TagManagerClient $client */
            $client  = app( TagManagerClient::class );
            $fetcher = new ContainerOverviewFetcher( $client );
            $data    = $fetcher->fetch( $connection, $accountId, $containerId, '' === $workspaceId ? null : $workspaceId );

            return response()->json( $data->toArray() );
        } catch ( BaseNotInstalledException $e ) {
            return response()->json( [
                'error'   => 'base_not_installed',
                'message' => $e->getMessage(),
            ], 501 );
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
}
