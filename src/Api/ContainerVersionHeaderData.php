<?php

/**
 * DTO for a Tag Manager container version header.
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
 * `accounts.containers.version_headers.latest`.
 *
 * Version headers are lightweight — the full version body is only
 * fetched when the caller needs the historical config.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class ContainerVersionHeaderData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $accountId,
        public readonly string $containerId,
        public readonly string $containerVersionId,
        public readonly string $name,
        public readonly bool $deleted,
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
            containerVersionId: (string) ( $row['containerVersionId'] ?? '' ),
            name: (string) ( $row['name'] ?? '' ),
            deleted: (bool) ( $row['deleted'] ?? false ),
            raw: $row,
        );
    }

    /**
     * @return array{accountId: string, containerId: string, containerVersionId: string, name: string, deleted: bool}
     */
    public function toArray(): array
    {
        return [
            'accountId'          => $this->accountId,
            'containerId'        => $this->containerId,
            'containerVersionId' => $this->containerVersionId,
            'name'               => $this->name,
            'deleted'            => $this->deleted,
        ];
    }
}
