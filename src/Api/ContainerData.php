<?php

/**
 * DTO for a Tag Manager container.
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
 * `accounts.containers.list` and `accounts.containers.get`.
 *
 * `publicId` is the human-facing GTM-XXXXXXX identifier apps embed in
 * the snippet; `containerId` is the numeric identifier the API path
 * segments use.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class ContainerData
{
    /**
     * @param  list<string>  $usageContext  API values like "web", "android", etc.
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $accountId,
        public readonly string $containerId,
        public readonly string $publicId,
        public readonly string $name,
        public readonly string $path,
        public readonly array $usageContext = [],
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
        $usage = $row['usageContext'] ?? [];
        $usage = is_array( $usage ) ? array_values( array_map( 'strval', $usage ) ) : [];

        return new self(
            accountId: (string) ( $row['accountId'] ?? '' ),
            containerId: (string) ( $row['containerId'] ?? '' ),
            publicId: (string) ( $row['publicId'] ?? '' ),
            name: (string) ( $row['name'] ?? '' ),
            path: (string) ( $row['path'] ?? '' ),
            usageContext: $usage,
            raw: $row,
        );
    }

    /**
     * @return array{accountId: string, containerId: string, publicId: string, name: string, path: string, usageContext: list<string>}
     */
    public function toArray(): array
    {
        return [
            'accountId'    => $this->accountId,
            'containerId'  => $this->containerId,
            'publicId'     => $this->publicId,
            'name'         => $this->name,
            'path'         => $this->path,
            'usageContext' => $this->usageContext,
        ];
    }
}
