<?php

/**
 * DTO for a Tag Manager tag.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Api;

/**
 * Read-only value object over the JSON shape returned by
 * `accounts.containers.workspaces.tags.list`.
 *
 * `firingTriggerId` and `blockingTriggerId` are exposed as lists of
 * trigger IDs so consumers can join to {@see TriggerData} without
 * walking the raw shape.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class TagData
{
    public const STATUS_PAUSED = 'paused';

    public const STATUS_ACTIVE = 'active';

    /**
     * @param  list<string>  $firingTriggerIds
     * @param  list<string>  $blockingTriggerIds
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $accountId,
        public readonly string $containerId,
        public readonly string $workspaceId,
        public readonly string $tagId,
        public readonly string $name,
        public readonly string $type,
        public readonly string $status,
        public readonly array $firingTriggerIds = [],
        public readonly array $blockingTriggerIds = [],
        public readonly array $raw = [],
    ) {
    }

    /**
     * Build the DTO from a single response row.
     *
     * The API exposes pause state via the `paused` boolean field.
     * We collapse that into a simple string status so UIs can render
     * a badge without re-deriving it.
     *
     * @since 1.0.0
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray( array $row ): self
    {
        $firing   = $row['firingTriggerId'] ?? [];
        $blocking = $row['blockingTriggerId'] ?? [];

        return new self(
            accountId: (string) ( $row['accountId'] ?? '' ),
            containerId: (string) ( $row['containerId'] ?? '' ),
            workspaceId: (string) ( $row['workspaceId'] ?? '' ),
            tagId: (string) ( $row['tagId'] ?? '' ),
            name: (string) ( $row['name'] ?? '' ),
            type: (string) ( $row['type'] ?? '' ),
            status: ( true === ( $row['paused'] ?? false ) ) ? self::STATUS_PAUSED : self::STATUS_ACTIVE,
            firingTriggerIds: is_array( $firing ) ? array_values( array_map( 'strval', $firing ) ) : [],
            blockingTriggerIds: is_array( $blocking ) ? array_values( array_map( 'strval', $blocking ) ) : [],
            raw: $row,
        );
    }

    /**
     * @return array{accountId: string, containerId: string, workspaceId: string, tagId: string, name: string, type: string, status: string, firingTriggerIds: list<string>, blockingTriggerIds: list<string>}
     */
    public function toArray(): array
    {
        return [
            'accountId'          => $this->accountId,
            'containerId'        => $this->containerId,
            'workspaceId'        => $this->workspaceId,
            'tagId'              => $this->tagId,
            'name'               => $this->name,
            'type'               => $this->type,
            'status'             => $this->status,
            'firingTriggerIds'   => $this->firingTriggerIds,
            'blockingTriggerIds' => $this->blockingTriggerIds,
        ];
    }
}
