<?php

/**
 * DTO for a Tag Manager variable.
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
 * `accounts.containers.workspaces.variables.list`.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class VariableData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $accountId,
        public readonly string $containerId,
        public readonly string $workspaceId,
        public readonly string $variableId,
        public readonly string $name,
        public readonly string $type,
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
            variableId: (string) ( $row['variableId'] ?? '' ),
            name: (string) ( $row['name'] ?? '' ),
            type: (string) ( $row['type'] ?? '' ),
            raw: $row,
        );
    }

    /**
     * @return array{accountId: string, containerId: string, workspaceId: string, variableId: string, name: string, type: string}
     */
    public function toArray(): array
    {
        return [
            'accountId'   => $this->accountId,
            'containerId' => $this->containerId,
            'workspaceId' => $this->workspaceId,
            'variableId'  => $this->variableId,
            'name'        => $this->name,
            'type'        => $this->type,
        ];
    }
}
