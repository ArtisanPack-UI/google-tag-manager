<?php

/**
 * Fetcher composing the container overview response.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Api;

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;

/**
 * Composes {@see TagManagerClient} calls into a single
 * {@see ContainerOverviewData} DTO for the surface UI.
 *
 * The workspace to summarize defaults to the first workspace the
 * container exposes (typically "Default Workspace") when the caller
 * does not supply one — a reasonable choice for read-only display.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class ContainerOverviewFetcher
{
    public function __construct(
        protected TagManagerClient $client,
    ) {
    }

    /**
     * @since 1.0.0
     *
     * @throws ApiException
     */
    public function fetch( GoogleConnection $connection, string $accountId, string $containerId, ?string $workspaceId = null ): ContainerOverviewData
    {
        $container  = $this->client->getContainer( $connection, $accountId, $containerId );
        $workspaces = $this->client->listWorkspaces( $connection, $accountId, $containerId );

        if ( [] === $workspaces ) {
            throw ApiException::missingConfiguration( 'workspace' );
        }

        $workspace = $this->resolveWorkspace( $workspaces, $workspaceId );

        $tags      = $this->client->listTags( $connection, $accountId, $containerId, $workspace->workspaceId );
        $triggers  = $this->client->listTriggers( $connection, $accountId, $containerId, $workspace->workspaceId );
        $variables = $this->client->listVariables( $connection, $accountId, $containerId, $workspace->workspaceId );
        $latest    = $this->client->latestVersionHeader( $connection, $accountId, $containerId );

        return new ContainerOverviewData(
            container: $container,
            workspace: $workspace,
            tagCount: count( $tags ),
            triggerCount: count( $triggers ),
            variableCount: count( $variables ),
            latestVersion: $latest,
        );
    }

    /**
     * @param  list<WorkspaceData>  $workspaces
     *
     * @throws ApiException When the caller-supplied workspaceId is not in the container.
     */
    protected function resolveWorkspace( array $workspaces, ?string $workspaceId ): WorkspaceData
    {
        if ( null === $workspaceId ) {
            return $workspaces[0];
        }

        foreach ( $workspaces as $workspace ) {
            if ( $workspace->workspaceId === $workspaceId ) {
                return $workspace;
            }
        }

        throw ApiException::unknownWorkspace( $workspaceId );
    }
}
