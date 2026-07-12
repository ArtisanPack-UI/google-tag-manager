<?php

declare( strict_types=1 );

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Livewire\ContainerOverview;
use ArtisanPackUI\GoogleTagManager\Livewire\TagList;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach( function (): void {
    BaseInstalled::setForTesting( true );

    // Bind a resolver stub so the components see a connected account
    // regardless of the (test-only) auth guard.
    app()->instance( GoogleConnectionResolver::class, new class extends GoogleConnectionResolver {
        public function forUser( ?Authenticatable $user ): ?GoogleConnection
        {
            return makeGtmConnectedConnection();
        }
    } );

    // Bind the client singleton against a stub TokenManager so component
    // mounts do not blow up on missing base wiring.
    app()->instance(
        TagManagerClient::class,
        new TagManagerClient(
            config: app( 'config' ),
            http: app( HttpFactory::class ),
            tokens: makeGtmStubTokenManager( 'test-token' ),
        ),
    );
} );

it( 'ContainerOverview mounts with a populated summary from a mocked API', function (): void {
    Http::fake( [
        '*version_headers:latest*' => Http::response( [
            'containerVersionId' => '42', 'name' => 'Launch',
        ], 200 ),
        '*/tags'         => Http::response( [ 'tag' => [ [ 'tagId' => '10', 'name' => 't', 'type' => 'html' ] ] ], 200 ),
        '*/triggers'     => Http::response( [ 'trigger' => [ [ 'triggerId' => '20', 'name' => 'All Pages', 'type' => 'pageview' ] ] ], 200 ),
        '*/variables'    => Http::response( [ 'variable' => [ [ 'variableId' => '30', 'name' => 'v', 'type' => 'u' ] ] ], 200 ),
        '*/workspaces'   => Http::response( [ 'workspace' => [ [ 'workspaceId' => '3', 'name' => 'Default Workspace' ] ] ], 200 ),
        '*/containers/5' => Http::response( [
            'accountId' => '1', 'containerId' => '5', 'publicId' => 'GTM-A', 'name' => 'Marketing Site',
        ], 200 ),
    ] );

    Livewire::test( ContainerOverview::class, [
        'accountId'   => '1',
        'containerId' => '5',
    ] )
        ->assertSet( 'baseInstalled', true )
        ->assertSet( 'hasData', true )
        ->assertSet( 'errorMessage', null )
        ->assertSet( 'name', 'Marketing Site' )
        ->assertSet( 'publicId', 'GTM-A' )
        ->assertSet( 'workspaceName', 'Default Workspace' )
        ->assertSet( 'tagCount', 1 )
        ->assertSet( 'triggerCount', 1 )
        ->assertSet( 'variableCount', 1 )
        ->assertSet( 'latestVersionName', 'Launch' )
        ->assertSee( 'Marketing Site' )
        ->assertSee( 'GTM-A' )
        ->assertSee( 'Default Workspace' );
} );

it( 'ContainerOverview flips baseInstalled to false when the base package is missing', function (): void {
    BaseInstalled::setForTesting( false );

    Livewire::test( ContainerOverview::class, [
        'accountId'   => '1',
        'containerId' => '5',
    ] )
        ->assertSet( 'baseInstalled', false )
        ->assertSee( 'requires the base google package' );
} );

it( 'TagList mounts, hydrates rows, and renders each tag row', function (): void {
    Http::fake( [
        '*/tags'     => Http::response( [ 'tag' => [
            [ 'tagId' => '10', 'name' => 'GA4 Pageview', 'type' => 'gaawe', 'firingTriggerId' => [ '20' ] ],
            [ 'tagId' => '11', 'name' => 'Ads Conversion', 'type' => 'awct', 'paused' => true, 'firingTriggerId' => [ '20' ] ],
        ] ], 200 ),
        '*/triggers' => Http::response( [ 'trigger' => [
            [ 'triggerId' => '20', 'name' => 'All Pages', 'type' => 'pageview' ],
        ] ], 200 ),
    ] );

    Livewire::test( TagList::class, [
        'accountId'   => '1',
        'containerId' => '5',
        'workspaceId' => '3',
    ] )
        ->assertSet( 'baseInstalled', true )
        ->assertSet( 'errorMessage', null )
        ->assertSee( 'GA4 Pageview' )
        ->assertSee( 'Ads Conversion' )
        ->assertSee( 'All Pages' );
} );

it( 'TagList sorts by column, flips direction on second click, and re-orders the rendered rows', function (): void {
    Http::fake( [
        '*/tags'     => Http::response( [ 'tag' => [
            [ 'tagId' => '1', 'name' => 'Beta', 'type' => 'html' ],
            [ 'tagId' => '2', 'name' => 'Alpha', 'type' => 'html' ],
        ] ], 200 ),
        '*/triggers' => Http::response( [ 'trigger' => [] ], 200 ),
    ] );

    Livewire::test( TagList::class, [
        'accountId'   => '1',
        'containerId' => '5',
        'workspaceId' => '3',
    ] )
        ->assertSeeInOrder( [ 'Alpha', 'Beta' ] )
        ->call( 'sortByColumn', 'name' )
        ->assertSet( 'sortDir', 'desc' )
        ->assertSeeInOrder( [ 'Beta', 'Alpha' ] )
        ->call( 'sortByColumn', 'name' )
        ->assertSet( 'sortDir', 'asc' )
        ->assertSeeInOrder( [ 'Alpha', 'Beta' ] );
} );

it( 'TagList ignores an unknown sort column and does not mutate state', function (): void {
    Http::fake( [
        '*/tags'     => Http::response( [ 'tag' => [] ], 200 ),
        '*/triggers' => Http::response( [ 'trigger' => [] ], 200 ),
    ] );

    Livewire::test( TagList::class, [
        'accountId'   => '1',
        'containerId' => '5',
        'workspaceId' => '3',
    ] )
        ->call( 'sortByColumn', 'not-a-real-column' )
        ->assertSet( 'sortBy', 'name' )
        ->assertSet( 'sortDir', 'asc' );
} );

it( 'TagList pagination advances, renders the right rows on each page, and clamps at the last page', function (): void {
    // 25 tags named A00 … A24. perPage default is 10, so:
    //   page 1 → A00 … A09
    //   page 2 → A10 … A19
    //   page 3 → A20 … A24
    $tags = [];
    for ( $i = 0; $i < 25; $i++ ) {
        $tags[] = [ 'tagId' => (string) $i, 'name' => sprintf( 'A%02d', $i ), 'type' => 'html' ];
    }

    Http::fake( [
        '*tags*'     => Http::response( [ 'tag' => $tags ], 200 ),
        '*/triggers' => Http::response( [ 'trigger' => [] ], 200 ),
    ] );

    $component = Livewire::test( TagList::class, [
        'accountId' => '1', 'containerId' => '5', 'workspaceId' => '3',
    ] )
        ->assertSet( 'page', 1 )
        ->assertSee( 'A00' )
        ->assertSee( 'A09' )
        ->assertDontSee( 'A10' );

    $component->call( 'nextPage' )
        ->assertSet( 'page', 2 )
        ->assertSee( 'A10' )
        ->assertSee( 'A19' )
        ->assertDontSee( 'A00' );

    $component->call( 'nextPage' )
        ->assertSet( 'page', 3 )
        ->assertSee( 'A20' )
        ->assertSee( 'A24' )
        ->assertDontSee( 'A10' );

    // 25 tags / 10 per page = 3 pages. Fourth nextPage must clamp.
    $component->call( 'nextPage' )
        ->assertSet( 'page', 3 );

    $component->call( 'previousPage' )
        ->assertSet( 'page', 2 )
        ->assertSee( 'A10' );
} );

it( 'TagList renders the missing-base call to action when base is absent', function (): void {
    BaseInstalled::setForTesting( false );

    Livewire::test( TagList::class, [
        'accountId'   => '1',
        'containerId' => '5',
        'workspaceId' => '3',
    ] )
        ->assertSet( 'baseInstalled', false )
        ->assertSee( 'requires the base google package' );
} );
