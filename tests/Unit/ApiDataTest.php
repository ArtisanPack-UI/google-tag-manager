<?php

declare( strict_types=1 );

use ArtisanPackUI\GoogleTagManager\Api\AccountData;
use ArtisanPackUI\GoogleTagManager\Api\ContainerData;
use ArtisanPackUI\GoogleTagManager\Api\ContainerOverviewData;
use ArtisanPackUI\GoogleTagManager\Api\ContainerVersionHeaderData;
use ArtisanPackUI\GoogleTagManager\Api\TagData;
use ArtisanPackUI\GoogleTagManager\Api\TagListData;
use ArtisanPackUI\GoogleTagManager\Api\TriggerData;
use ArtisanPackUI\GoogleTagManager\Api\VariableData;
use ArtisanPackUI\GoogleTagManager\Api\WorkspaceData;

it( 'parses AccountData from a response row', function (): void {
    $account = AccountData::fromArray( [
        'accountId' => '1234',
        'name'      => 'Example Co',
        'path'      => 'accounts/1234',
    ] );

    expect( $account->accountId )->toBe( '1234' );
    expect( $account->name )->toBe( 'Example Co' );
    expect( $account->path )->toBe( 'accounts/1234' );
    expect( $account->toArray() )->toBe( [
        'accountId' => '1234',
        'name'      => 'Example Co',
        'path'      => 'accounts/1234',
    ] );
} );

it( 'parses ContainerData with usage context', function (): void {
    $container = ContainerData::fromArray( [
        'accountId'    => '1234',
        'containerId'  => '5555',
        'publicId'     => 'GTM-XXXX',
        'name'         => 'Marketing Site',
        'path'         => 'accounts/1234/containers/5555',
        'usageContext' => [ 'web' ],
    ] );

    expect( $container->publicId )->toBe( 'GTM-XXXX' );
    expect( $container->usageContext )->toBe( [ 'web' ] );
} );

it( 'derives tag status from the paused flag', function (): void {
    $paused = TagData::fromArray( [
        'tagId'  => '1',
        'name'   => 'GA4 - Pageview',
        'type'   => 'gaawe',
        'paused' => true,
    ] );

    expect( $paused->status )->toBe( TagData::STATUS_PAUSED );

    $active = TagData::fromArray( [
        'tagId' => '2',
        'name'  => 'GA4 - Purchase',
        'type'  => 'gaawe',
    ] );

    expect( $active->status )->toBe( TagData::STATUS_ACTIVE );
} );

it( 'parses tag firing/blocking trigger IDs as lists of strings', function (): void {
    $tag = TagData::fromArray( [
        'tagId'             => '1',
        'name'              => 'Test tag',
        'type'              => 'html',
        'firingTriggerId'   => [ 10, '20' ],
        'blockingTriggerId' => [ 30 ],
    ] );

    expect( $tag->firingTriggerIds )->toBe( [ '10', '20' ] );
    expect( $tag->blockingTriggerIds )->toBe( [ '30' ] );
} );

it( 'parses TriggerData and VariableData', function (): void {
    $trigger = TriggerData::fromArray( [
        'triggerId' => '10',
        'name'      => 'All Pages',
        'type'      => 'pageview',
    ] );

    $variable = VariableData::fromArray( [
        'variableId' => '1',
        'name'       => 'Page URL',
        'type'       => 'u',
    ] );

    expect( $trigger->name )->toBe( 'All Pages' );
    expect( $variable->type )->toBe( 'u' );
} );

it( 'parses WorkspaceData and ContainerVersionHeaderData', function (): void {
    $workspace = WorkspaceData::fromArray( [
        'workspaceId' => '3',
        'name'        => 'Default Workspace',
    ] );

    $version = ContainerVersionHeaderData::fromArray( [
        'containerVersionId' => '42',
        'name'               => 'Weekly release',
        'deleted'            => false,
    ] );

    expect( $workspace->workspaceId )->toBe( '3' );
    expect( $version->containerVersionId )->toBe( '42' );
    expect( $version->deleted )->toBeFalse();
} );

it( 'hydrates trigger names into TagListData', function (): void {
    $tag = TagData::fromArray( [
        'tagId'           => '1',
        'name'            => 'Test tag',
        'type'            => 'html',
        'firingTriggerId' => [ '10', '20' ],
    ] );

    $list = new TagListData(
        tags: [ $tag ],
        triggerNames: [ '10' => 'All Pages', '20' => 'Add to Cart' ],
    );

    $payload = $list->toArray();

    expect( $payload['tags'][0]['firingTriggers'] )->toBe( [
        [ 'id' => '10', 'name' => 'All Pages' ],
        [ 'id' => '20', 'name' => 'Add to Cart' ],
    ] );
} );

it( 'falls back to trigger ID when name is unknown', function (): void {
    $tag = TagData::fromArray( [
        'tagId'           => '1',
        'name'            => 'Orphan',
        'type'            => 'html',
        'firingTriggerId' => [ '99' ],
    ] );

    $list = new TagListData( tags: [ $tag ], triggerNames: [] );

    expect( $list->toArray()['tags'][0]['firingTriggers'] )->toBe( [
        [ 'id' => '99', 'name' => '99' ],
    ] );
} );

it( 'serialises ContainerOverviewData with null latestVersion', function (): void {
    $container = ContainerData::fromArray( [
        'accountId' => '1', 'containerId' => '2', 'publicId' => 'GTM-X', 'name' => 'C',
    ] );

    $workspace = WorkspaceData::fromArray( [ 'workspaceId' => '3', 'name' => 'W' ] );

    $overview = new ContainerOverviewData(
        container: $container,
        workspace: $workspace,
        tagCount: 5,
        triggerCount: 3,
        variableCount: 2,
        latestVersion: null,
    );

    $payload = $overview->toArray();

    expect( $payload['counts'] )->toBe( [ 'tags' => 5, 'triggers' => 3, 'variables' => 2 ] );
    expect( $payload['latestVersion'] )->toBeNull();
    expect( $payload['container']['publicId'] )->toBe( 'GTM-X' );
} );
