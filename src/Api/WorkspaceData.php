<?php

/**
 * DTO for a Tag Manager workspace.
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
 * `accounts.containers.workspaces.list`.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class WorkspaceData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $accountId,
        public readonly string $containerId,
        public readonly string $workspaceId,
        public readonly string $name,
        public readonly string $path,
        public readonly array $raw = [],
    ) {
    }

    /**
     * Build the DTO from a single response row.
     *
     * @since 1.0.0
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray( array $row ): self
    {
        return new self(
            accountId: (string) ( $row['accountId'] ?? '' ),
            containerId: (string) ( $row['containerId'] ?? '' ),
            workspaceId: (string) ( $row['workspaceId'] ?? '' ),
            name: (string) ( $row['name'] ?? '' ),
            path: (string) ( $row['path'] ?? '' ),
            raw: $row,
        );
    }

    /**
     * @return array{accountId: string, containerId: string, workspaceId: string, name: string, path: string}
     */
    public function toArray(): array
    {
        return [
            'accountId'   => $this->accountId,
            'containerId' => $this->containerId,
            'workspaceId' => $this->workspaceId,
            'name'        => $this->name,
            'path'        => $this->path,
        ];
    }
}
