<?php

declare( strict_types=1 );

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

function makeGtmTestUser(): Authenticatable
{
    return new class implements Authenticatable {
        public function getAuthIdentifierName(): string
        {
            return 'id';
        }

        public function getAuthIdentifier(): int
        {
            return 1;
        }

        public function getAuthPasswordName(): string
        {
            return 'password';
        }

        public function getAuthPassword(): string
        {
            return '';
        }

        public function getRememberToken(): string
        {
            return '';
        }

        public function setRememberToken( $value ): void
        {
        }

        public function getRememberTokenName(): string
        {
            return '';
        }
    };
}

beforeEach( function (): void {
    BaseInstalled::setForTesting( true );

    // Rebuild the resolved instance so the test can bind a stub.
    app()->forgetInstance( TagManagerClient::class );
    app()->instance(
        TagManagerClient::class,
        new TagManagerClient(
            config: app( 'config' ),
            http: app( HttpFactory::class ),
            tokens: makeGtmStubTokenManager( 'test-token' ),
        ),
    );

    // Point the routes at "api" middleware so tests don't need session /
    // CSRF setup. The service provider's route group already loaded with
    // the default "web,auth" middleware, so we re-register under a fresh
    // group here for the test.
    Route::group( [
        'prefix'     => 'gtm-test',
        'middleware' => [ 'api' ],
    ], function (): void {
        Route::get( 'container-overview', ArtisanPackUI\GoogleTagManager\Http\Controllers\ContainerOverviewController::class );
        Route::get( 'tags', ArtisanPackUI\GoogleTagManager\Http\Controllers\TagListController::class );
    } );
} );

it( 'container-overview 401s when the user is unauthenticated', function (): void {
    $response = $this->getJson( '/gtm-test/container-overview?account_id=1&container_id=5' );

    $response->assertStatus( 401 );
} );

it( 'container-overview 501s when the base package is missing', function (): void {
    BaseInstalled::setForTesting( false );

    $response = $this->getJson( '/gtm-test/container-overview?account_id=1&container_id=5' );

    $response->assertStatus( 501 );
    $response->assertJson( [ 'error' => 'base_not_installed' ] );
} );

it( 'container-overview 422s when account_id or container_id are missing', function (): void {
    $response = $this->actingAs( makeGtmTestUser() )
        ->getJson( '/gtm-test/container-overview' );

    $response->assertStatus( 422 );
} );

it( 'container-overview 409s when no Google account is connected', function (): void {
    app()->instance( GoogleConnectionResolver::class, new class extends GoogleConnectionResolver {
        public function forUser( ?Authenticatable $user ): ?GoogleConnection
        {
            return null;
        }
    } );

    $response = $this->actingAs( makeGtmTestUser() )
        ->getJson( '/gtm-test/container-overview?account_id=1&container_id=5' );

    $response->assertStatus( 409 );
    $response->assertJson( [ 'error' => 'not_connected' ] );
} );

it( 'container-overview returns the composed payload for a connected user', function (): void {
    app()->instance( GoogleConnectionResolver::class, new class extends GoogleConnectionResolver {
        public function forUser( ?Authenticatable $user ): ?GoogleConnection
        {
            return makeGtmConnectedConnection();
        }
    } );

    Http::fake( [
        '*version_headers:latest*' => Http::response( [ 'containerVersionId' => '42', 'name' => 'Launch' ], 200 ),
        '*/tags'                   => Http::response( [ 'tag' => [ [ 'tagId' => '10' ] ] ], 200 ),
        '*/triggers'               => Http::response( [ 'trigger' => [] ], 200 ),
        '*/variables'              => Http::response( [ 'variable' => [] ], 200 ),
        '*/workspaces'             => Http::response( [ 'workspace' => [ [ 'workspaceId' => '3', 'name' => 'Default' ] ] ], 200 ),
        '*/containers/5'           => Http::response( [
            'accountId' => '1', 'containerId' => '5', 'publicId' => 'GTM-A', 'name' => 'Marketing',
        ], 200 ),
    ] );

    $response = $this->actingAs( makeGtmTestUser() )
        ->getJson( '/gtm-test/container-overview?account_id=1&container_id=5' );

    $response->assertOk();
    $response->assertJson( [
        'container' => [ 'publicId' => 'GTM-A' ],
        'workspace' => [ 'workspaceId' => '3' ],
        'counts'    => [ 'tags' => 1, 'triggers' => 0, 'variables' => 0 ],
    ] );
} );

it( 'tags 422s when required IDs are missing', function (): void {
    $response = $this->actingAs( makeGtmTestUser() )
        ->getJson( '/gtm-test/tags?account_id=1&container_id=5' );

    $response->assertStatus( 422 );
} );

it( 'tags returns the composed tag list for a connected user', function (): void {
    app()->instance( GoogleConnectionResolver::class, new class extends GoogleConnectionResolver {
        public function forUser( ?Authenticatable $user ): ?GoogleConnection
        {
            return makeGtmConnectedConnection();
        }
    } );

    Http::fake( [
        '*/tags'     => Http::response( [ 'tag' => [
            [ 'tagId' => '10', 'name' => 'GA4', 'type' => 'gaawe', 'firingTriggerId' => [ '20' ] ],
        ] ], 200 ),
        '*/triggers' => Http::response( [ 'trigger' => [
            [ 'triggerId' => '20', 'name' => 'All Pages', 'type' => 'pageview' ],
        ] ], 200 ),
    ] );

    $response = $this->actingAs( makeGtmTestUser() )
        ->getJson( '/gtm-test/tags?account_id=1&container_id=5&workspace_id=3' );

    $response->assertOk();
    $response->assertJsonPath( 'tags.0.name', 'GA4' );
    $response->assertJsonPath( 'tags.0.firingTriggers.0.name', 'All Pages' );
} );
