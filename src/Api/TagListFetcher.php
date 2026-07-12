<?php

/**
 * Fetcher composing the tag list response.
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
 * {@see TagListData} DTO for the tag list surface UI.
 *
 * Also fetches the workspace's triggers so the surface can render
 * each tag's firing triggers by name rather than raw ID.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class TagListFetcher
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
    public function fetch( GoogleConnection $connection, string $accountId, string $containerId, string $workspaceId ): TagListData
    {
        $tags     = $this->client->listTags( $connection, $accountId, $containerId, $workspaceId );
        $triggers = $this->client->listTriggers( $connection, $accountId, $containerId, $workspaceId );

        $lookup = [];

        foreach ( $triggers as $trigger ) {
            $lookup[ $trigger->triggerId ] = $trigger->name;
        }

        return new TagListData( $tags, $lookup );
    }
}
