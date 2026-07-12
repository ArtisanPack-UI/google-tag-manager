<?php

declare( strict_types=1 );

use ArtisanPackUI\Google\Exceptions\TokenRefreshException;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Exceptions\BaseNotInstalledException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach( function (): void {
    BaseInstalled::setForTesting( true );
} );

it( 'lists accounts as typed DTOs', function (): void {
    Http::fake( [
        '*' => Http::response( [
            'account' => [
                [ 'accountId' => '1', 'name' => 'Example', 'path' => 'accounts/1' ],
                [ 'accountId' => '2', 'name' => 'Other',   'path' => 'accounts/2' ],
            ],
        ], 200 ),
    ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'test-token' ),
    );

    $accounts = $client->listAccounts( makeGtmConnectedConnection() );

    expect( $accounts )->toHaveCount( 2 );
    expect( $accounts[0]->accountId )->toBe( '1' );
    expect( $accounts[1]->name )->toBe( 'Other' );

    Http::assertSent( function ( Illuminate\Http\Client\Request $request ): bool {
        expect( $request->url() )->toContain( 'tagmanager/v2/accounts' );
        expect( $request->header( 'Authorization' )[0] ?? '' )->toBe( 'Bearer test-token' );

        return true;
    } );
} );

it( 'lists containers under an account', function (): void {
    Http::fake( [
        '*' => Http::response( [
            'container' => [
                [ 'accountId' => '1', 'containerId' => '5', 'publicId' => 'GTM-A', 'name' => 'Web' ],
            ],
        ], 200 ),
    ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    $containers = $client->listContainers( makeGtmConnectedConnection(), '1' );

    expect( $containers )->toHaveCount( 1 );
    expect( $containers[0]->publicId )->toBe( 'GTM-A' );
} );

it( 'lists workspaces, tags, triggers, and variables under a workspace', function (): void {
    Http::fake( [
        '*/tags'       => Http::response( [ 'tag'      => [ [ 'tagId' => '10', 'name' => 'GA4', 'type' => 'gaawe' ] ] ], 200 ),
        '*/triggers'   => Http::response( [ 'trigger'  => [ [ 'triggerId' => '20', 'name' => 'All Pages', 'type' => 'pageview' ] ] ], 200 ),
        '*/variables'  => Http::response( [ 'variable' => [ [ 'variableId' => '30', 'name' => 'Page URL', 'type' => 'u' ] ] ], 200 ),
        '*/workspaces' => Http::response( [ 'workspace' => [ [ 'workspaceId' => '3', 'name' => 'Default' ] ] ], 200 ),
    ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    $conn = makeGtmConnectedConnection();

    expect( $client->listWorkspaces( $conn, '1', '5' )[0]->workspaceId )->toBe( '3' );
    expect( $client->listTags( $conn, '1', '5', '3' )[0]->tagId )->toBe( '10' );
    expect( $client->listTriggers( $conn, '1', '5', '3' )[0]->triggerId )->toBe( '20' );
    expect( $client->listVariables( $conn, '1', '5', '3' )[0]->variableId )->toBe( '30' );
} );

it( 'returns null from latestVersionHeader when the container has never been published', function (): void {
    Http::fake( [
        '*version_headers:latest*' => Http::response( [ 'error' => 'not found' ], 404 ),
    ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    expect( $client->latestVersionHeader( makeGtmConnectedConnection(), '1', '5' ) )->toBeNull();
} );

it( 'exposes the HTTP status on ApiException::apiError so 404 detection survives translation', function (): void {
    $exception = ApiException::apiError( 404, 'not found' );

    expect( $exception->status )->toBe( 404 );
} );

it( 'follows nextPageToken across pages when listing tags', function (): void {
    Http::fake( function ( Illuminate\Http\Client\Request $request ) {
        if ( str_contains( $request->url(), 'pageToken=next-1' ) ) {
            return Http::response( [
                'tag' => [ [ 'tagId' => '11', 'name' => 'B', 'type' => 'html' ] ],
            ], 200 );
        }

        return Http::response( [
            'tag'           => [ [ 'tagId' => '10', 'name' => 'A', 'type' => 'html' ] ],
            'nextPageToken' => 'next-1',
        ], 200 );
    } );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    $tags = $client->listTags( makeGtmConnectedConnection(), '1', '5', '3' );

    expect( $tags )->toHaveCount( 2 );
    expect( $tags[0]->tagId )->toBe( '10' );
    expect( $tags[1]->tagId )->toBe( '11' );
    Http::assertSentCount( 2 );
} );

it( 'returns a ContainerVersionHeaderData when the container has a published version', function (): void {
    Http::fake( [
        '*version_headers:latest*' => Http::response( [
            'accountId'          => '1',
            'containerId'        => '5',
            'containerVersionId' => '42',
            'name'               => 'Launch',
        ], 200 ),
    ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    $header = $client->latestVersionHeader( makeGtmConnectedConnection(), '1', '5' );

    expect( $header )->not->toBeNull();
    expect( $header->containerVersionId )->toBe( '42' );
} );

it( 'throws BaseNotInstalledException when the base package is not detected', function (): void {
    BaseInstalled::setForTesting( false );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    $client->listAccounts( makeGtmConnectedConnection() );
} )->throws( BaseNotInstalledException::class );

it( 'throws BaseNotInstalledException when the TokenManager is null', function (): void {
    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: null,
    );

    $client->listAccounts( makeGtmConnectedConnection() );
} )->throws( BaseNotInstalledException::class );

it( 'wraps API error responses in an ApiException', function (): void {
    Http::fake( [ '*' => Http::response( [ 'error' => 'permission denied' ], 403 ) ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    $client->listAccounts( makeGtmConnectedConnection() );
} )->throws( ApiException::class );

it( 'wraps a TokenRefreshException from the base package in an ApiException', function (): void {
    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmThrowingTokenManager( new TokenRefreshException( 'refresh denied' ) ),
    );

    try {
        $client->listAccounts( makeGtmConnectedConnection() );
        expect( true )->toBeFalse( 'expected ApiException' );
    } catch ( ApiException $e ) {
        expect( $e->getPrevious() )->toBeInstanceOf( TokenRefreshException::class );
    }
} );

it( 'wraps a transport failure in an ApiException', function (): void {
    Http::fake( function (): void {
        throw new ConnectionException( 'connection refused' );
    } );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    try {
        $client->listAccounts( makeGtmConnectedConnection() );
        expect( true )->toBeFalse( 'expected ApiException' );
    } catch ( ApiException $e ) {
        expect( $e->getPrevious() )->toBeInstanceOf( ConnectionException::class );
    }
} );

it( 'caches successful responses for the configured TTL', function (): void {
    config()->set( 'google-tag-manager.api.cache_ttl', 300 );

    Http::fake( [
        '*' => Http::response( [ 'account' => [ [ 'accountId' => '1', 'name' => 'A' ] ] ], 200 ),
    ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
        cache: Cache::store(),
    );

    $connection = makeGtmConnectedConnection();

    $first  = $client->listAccounts( $connection );
    $second = $client->listAccounts( $connection );

    expect( $first[0]->accountId )->toBe( $second[0]->accountId );

    Http::assertSentCount( 1 );
} );

it( 'falls back to a 30s timeout when the config value is null (a common env() footgun)', function (): void {
    config()->set( 'google-tag-manager.api.timeout', null );

    Http::fake( [ '*' => Http::response( [ 'account' => [] ], 200 ) ] );

    $client = new TagManagerClient(
        config: app( 'config' ),
        http: app( HttpFactory::class ),
        tokens: makeGtmStubTokenManager( 'x' ),
    );

    expect( $client->listAccounts( makeGtmConnectedConnection() ) )->toBe( [] );
} );

it( 'reports isAvailable() based on base install + token manager presence', function (): void {
    $client = new TagManagerClient( app( 'config' ), app( HttpFactory::class ), makeGtmStubTokenManager( 'x' ) );
    expect( $client->isAvailable() )->toBeTrue();

    BaseInstalled::setForTesting( false );
    expect( $client->isAvailable() )->toBeFalse();

    BaseInstalled::setForTesting( true );
    $noTokens = new TagManagerClient( app( 'config' ), app( HttpFactory::class ), null );
    expect( $noTokens->isAvailable() )->toBeFalse();
} );
