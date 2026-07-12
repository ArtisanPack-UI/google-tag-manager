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

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Api\ContainerOverviewFetcher;
use ArtisanPackUI\GoogleTagManager\Http\Controllers\Concerns\HandlesTagManagerRequests;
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
    use HandlesTagManagerRequests;

    public function __construct(
        protected ContainerOverviewFetcher $fetcher,
    ) {
    }

    public function __invoke( Request $request ): JsonResponse
    {
        $accountId   = $this->stringParam( $request, 'account_id' );
        $containerId = $this->stringParam( $request, 'container_id' );
        $workspaceId = $this->stringParam( $request, 'workspace_id' );

        if ( '' === $accountId || '' === $containerId ) {
            return $this->invalidRequest( __( 'account_id and container_id are required.' ) );
        }

        return $this->handleRequest(
            $request,
            __( 'The Tag Manager container overview requires the artisanpack-ui/google base package.' ),
            fn ( GoogleConnection $connection ): array => $this->fetcher->fetch(
                $connection,
                $accountId,
                $containerId,
                '' === $workspaceId ? null : $workspaceId,
            )->toArray(),
        );
    }
}
