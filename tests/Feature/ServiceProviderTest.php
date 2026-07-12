<?php

declare( strict_types=1 );

use ArtisanPackUI\Google\Scopes\ScopeRegistry;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\GoogleTagManager;
use ArtisanPackUI\GoogleTagManager\Snippet\SnippetRenderer;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;

it( 'registers the SnippetRenderer as a singleton', function (): void {
    $first  = app( SnippetRenderer::class );
    $second = app( SnippetRenderer::class );

    expect( $first )->toBe( $second );
} );

it( 'registers the TagManagerClient as a singleton', function (): void {
    $first  = app( TagManagerClient::class );
    $second = app( TagManagerClient::class );

    expect( $first )->toBe( $second );
} );

it( 'registers the GoogleConnectionResolver as a singleton', function (): void {
    $first  = app( GoogleConnectionResolver::class );
    $second = app( GoogleConnectionResolver::class );

    expect( $first )->toBe( $second );
} );

it( 'registers the main GoogleTagManager facade accessor', function (): void {
    expect( app( 'google-tag-manager' ) )->toBeInstanceOf( GoogleTagManager::class );
} );

it( 'contributes the tagmanager.readonly scope to the ScopeRegistry', function (): void {
    BaseInstalled::setForTesting( true );

    $registry = app( ScopeRegistry::class );

    expect( $registry->all() )->toContain( 'https://www.googleapis.com/auth/tagmanager.readonly' );
} );

it( 'has API when base is installed', function (): void {
    BaseInstalled::setForTesting( true );

    // Rebuild the aggregator since the setForTesting flip landed after
    // the container had already resolved it in the previous test.
    app()->forgetInstance( 'google-tag-manager' );
    $gtm = app( 'google-tag-manager' );

    expect( $gtm->hasApi() )->toBeTrue();
    expect( $gtm->client() )->toBeInstanceOf( TagManagerClient::class );
    expect( $gtm->snippet() )->toBeInstanceOf( SnippetRenderer::class );
} );

it( 'registers routes when base is installed', function (): void {
    BaseInstalled::setForTesting( true );

    expect( app( 'router' )->has( 'google-tag-manager.container-overview' ) )->toBeTrue();
    expect( app( 'router' )->has( 'google-tag-manager.tags' ) )->toBeTrue();
} );

it( 'compiles the gtmSnippet Blade directive to a call into SnippetRenderer', function (): void {
    $compiled = app( 'blade.compiler' )->compileString( '@gtmSnippet' );

    expect( $compiled )->toContain( 'SnippetRenderer' );
    expect( $compiled )->toContain( '->render()' );

    $head = app( 'blade.compiler' )->compileString( '@gtmSnippetHead' );

    expect( $head )->toContain( '->renderHead()' );

    $body = app( 'blade.compiler' )->compileString( '@gtmSnippetBody' );

    expect( $body )->toContain( '->renderBody()' );
} );
