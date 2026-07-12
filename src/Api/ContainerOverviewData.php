<?php

/**
 * DTO for the container overview surface.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Api;

/**
 * Composite value object combining the fields the container-overview
 * component displays: container identity, the resolved workspace,
 * counts of tags/triggers/variables, and the last-published version
 * header (or null when never published).
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class ContainerOverviewData
{
    public function __construct(
        public readonly ContainerData $container,
        public readonly WorkspaceData $workspace,
        public readonly int $tagCount,
        public readonly int $triggerCount,
        public readonly int $variableCount,
        public readonly ?ContainerVersionHeaderData $latestVersion,
    ) {
    }

    /**
     * @return array{
     *     container: array<string, mixed>,
     *     workspace: array<string, mixed>,
     *     counts: array{tags: int, triggers: int, variables: int},
     *     latestVersion: array<string, mixed>|null,
     * }
     */
    public function toArray(): array
    {
        return [
            'container'     => $this->container->toArray(),
            'workspace'     => $this->workspace->toArray(),
            'counts'        => [
                'tags'      => $this->tagCount,
                'triggers'  => $this->triggerCount,
                'variables' => $this->variableCount,
            ],
            'latestVersion' => $this->latestVersion?->toArray(),
        ];
    }
}
