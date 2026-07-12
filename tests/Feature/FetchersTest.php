<?php

declare( strict_types=1 );

use ArtisanPackUI\GoogleTagManager\Api\ContainerOverviewFetcher;
use ArtisanPackUI\GoogleTagManager\Api\TagListFetcher;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;

beforeEach( function (): void {
    BaseInstalled::setForTesting( true );
} );

it( 'composes the container overview payload from four API calls', function (): void {
    // Order matters — Laravel matches the first pattern that fits, so
    // list the most specific suffixes before the shorter ones.
    Http::fake( [
        '*version_headers:latest*' => Http::response( [
            'accountId'          => '1',
            'containerId'        => '5',
            'containerVersionId' => '42',
            'name'               => 'Launch',
        ], 200 ),
        '*/tags'         => Http::response( [ 'tag'      => [ [ 'tagId' => '10', 'name' => 't1', 'type' => 'html' ], [ 'tagId' => '11', 'name' => 't2', 'type' => 'html' ] ] ], 200 ),
        '*/triggers'     => Http::response( [ 'trigger'  => [ [ 'triggerId' => '20', 'name' => 'trig', 'type' => 'pageview' ] ] ], 200 ),
        '*/variables'    => Http::response( [ 'variable' => [ [ 'variableId' => '30', 'name' => 'v', 'type' => 'u' ], [ 'variableId' => '31', 'name' => 'v2', 'type' => 'u' ] ] ], 200 ),
        '*/workspaces'   => Http::response( [ 'workspace' => [ [ 'workspaceId' => '3', 'name' => 'Default Workspace' ] ] ], 200 ),
        '*/containers/5' => Http::response( [ 'accountId' => '1', 'containerId' => '5', 'publicId' => 'GTM-A', 'name' => 'Marketing' ], 200 ),
    ] );

    $client   = new TagManagerClient( app( 'config' ), app( HttpFactory::class ), makeGtmStubTokenManager( 'x' ) );
    $fetcher  = new ContainerOverviewFetcher( $client );
    $overview = $fetcher->fetch( makeGtmConnectedConnection(), '1', '5' );

    expect( $overview->container->publicId )->toBe( 'GTM-A' );
    expect( $overview->workspace->workspaceId )->toBe( '3' );
    expect( $overview->tagCount )->toBe( 2 );
    expect( $overview->triggerCount )->toBe( 1 );
    expect( $overview->variableCount )->toBe( 2 );
    expect( $overview->latestVersion?->containerVersionId )->toBe( '42' );
} );

it( 'reports null latestVersion when the container has never been published', function (): void {
    Http::fake( [
        '*version_headers:latest*' => Http::response( [ 'error' => 'not found' ], 404 ),
        '*/tags'                   => Http::response( [ 'tag' => [] ], 200 ),
        '*/triggers'               => Http::response( [ 'trigger' => [] ], 200 ),
        '*/variables'              => Http::response( [ 'variable' => [] ], 200 ),
        '*/workspaces'             => Http::response( [ 'workspace' => [ [ 'workspaceId' => '3', 'name' => 'Default' ] ] ], 200 ),
        '*/containers/5'           => Http::response( [ 'accountId' => '1', 'containerId' => '5', 'publicId' => 'GTM-A', 'name' => 'C' ], 200 ),
    ] );

    $client   = new TagManagerClient( app( 'config' ), app( HttpFactory::class ), makeGtmStubTokenManager( 'x' ) );
    $fetcher  = new ContainerOverviewFetcher( $client );
    $overview = $fetcher->fetch( makeGtmConnectedConnection(), '1', '5' );

    expect( $overview->latestVersion )->toBeNull();
} );

it( 'throws when the caller-supplied workspaceId is not in the container', function (): void {
    Http::fake( [
        '*/workspaces'   => Http::response( [ 'workspace' => [ [ 'workspaceId' => '3', 'name' => 'Default' ] ] ], 200 ),
        '*/containers/5' => Http::response( [ 'accountId' => '1', 'containerId' => '5', 'publicId' => 'GTM-A', 'name' => 'C' ], 200 ),
    ] );

    $client  = new TagManagerClient( app( 'config' ), app( HttpFactory::class ), makeGtmStubTokenManager( 'x' ) );
    $fetcher = new ContainerOverviewFetcher( $client );

    $fetcher->fetch( makeGtmConnectedConnection(), '1', '5', '999' );
} )->throws( ApiException::class );

it( 'joins firing triggers by name in TagListFetcher', function (): void {
    Http::fake( [
        '*/tags'     => Http::response( [ 'tag' => [
            [ 'tagId' => '10', 'name' => 'GA4 Pageview', 'type' => 'gaawe', 'firingTriggerId' => [ '20' ] ],
        ] ], 200 ),
        '*/triggers' => Http::response( [ 'trigger' => [
            [ 'triggerId' => '20', 'name' => 'All Pages', 'type' => 'pageview' ],
        ] ], 200 ),
    ] );

    $client  = new TagManagerClient( app( 'config' ), app( HttpFactory::class ), makeGtmStubTokenManager( 'x' ) );
    $fetcher = new TagListFetcher( $client );
    $list    = $fetcher->fetch( makeGtmConnectedConnection(), '1', '5', '3' );

    expect( $list->toArray()['tags'][0]['firingTriggers'] )->toBe( [
        [ 'id' => '20', 'name' => 'All Pages' ],
    ] );
} );
