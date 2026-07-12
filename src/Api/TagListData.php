<?php

/**
 * DTO for the tag list surface.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Api;

/**
 * Composite value object combining the tags in a workspace with the
 * lookup table needed to render "firing triggers" as human-readable
 * names instead of raw trigger IDs.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
final class TagListData
{
    /**
     * @param  list<TagData>  $tags
     * @param  array<string, string>  $triggerNames  Map of triggerId → name.
     */
    public function __construct(
        public readonly array $tags,
        public readonly array $triggerNames,
    ) {
    }

    /**
     * Serialise to the JSON shape the React/Vue components consume.
     *
     * The tags are pre-decorated with `firingTriggers` — a list of
     * `{ id, name }` objects — so consumers do not need to walk the
     * trigger lookup on the client.
     *
     * @since 1.0.0
     *
     * @return array{
     *     tags: list<array<string, mixed>>,
     * }
     */
    public function toArray(): array
    {
        $decorated = array_map( function ( TagData $tag ): array {
            $payload                     = $tag->toArray();
            $payload['firingTriggers']   = $this->hydrateTriggers( $tag->firingTriggerIds );
            $payload['blockingTriggers'] = $this->hydrateTriggers( $tag->blockingTriggerIds );

            return $payload;
        }, $this->tags );

        return [
            'tags' => array_values( $decorated ),
        ];
    }

    /**
     * @param  list<string>  $ids
     *
     * @return list<array{id: string, name: string}>
     */
    protected function hydrateTriggers( array $ids ): array
    {
        return array_values( array_map( fn ( string $id ): array => [
            'id'   => $id,
            'name' => $this->triggerNames[ $id ] ?? $id,
        ], $ids ) );
    }
}
