<?php

declare( strict_types=1 );

use ArtisanPackUI\GoogleTagManager\Snippet\SnippetRenderer;

it( 'renders nothing when disabled', function (): void {
    config()->set( 'google-tag-manager.snippet.enabled', false );
    config()->set( 'google-tag-manager.snippet.container_id', 'GTM-XXXXXXX' );

    $renderer = app( SnippetRenderer::class );

    expect( $renderer->isConfigured() )->toBeFalse();
    expect( $renderer->render() )->toBe( '' );
    expect( $renderer->renderHead() )->toBe( '' );
    expect( $renderer->renderBody() )->toBe( '' );
} );

it( 'renders nothing when no container ID is configured', function (): void {
    config()->set( 'google-tag-manager.snippet.enabled', true );
    config()->set( 'google-tag-manager.snippet.container_id', null );

    $renderer = app( SnippetRenderer::class );

    expect( $renderer->isConfigured() )->toBeFalse();
    expect( $renderer->containerId() )->toBeNull();
    expect( $renderer->render() )->toBe( '' );
} );

it( 'renders head script with the configured container ID', function (): void {
    config()->set( 'google-tag-manager.snippet.enabled', true );
    config()->set( 'google-tag-manager.snippet.container_id', 'GTM-ABC1234' );

    $renderer = app( SnippetRenderer::class );

    expect( $renderer->isConfigured() )->toBeTrue();

    $head = $renderer->renderHead();

    expect( $head )->toContain( "'GTM-ABC1234'" );
    expect( $head )->toContain( 'googletagmanager.com/gtm.js' );
    expect( $head )->toContain( '<!-- Google Tag Manager -->' );
} );

it( 'renders noscript body fallback with the configured container ID', function (): void {
    config()->set( 'google-tag-manager.snippet.enabled', true );
    config()->set( 'google-tag-manager.snippet.container_id', 'GTM-ABC1234' );

    $renderer = app( SnippetRenderer::class );

    $body = $renderer->renderBody();

    expect( $body )->toContain( '<noscript>' );
    expect( $body )->toContain( 'id=GTM-ABC1234' );
    expect( $body )->toContain( '<!-- Google Tag Manager (noscript) -->' );
} );

it( 'combines head and body markup on the full render', function (): void {
    config()->set( 'google-tag-manager.snippet.enabled', true );
    config()->set( 'google-tag-manager.snippet.container_id', 'GTM-ABC1234' );

    $renderer = app( SnippetRenderer::class );

    $rendered = $renderer->render();

    expect( $rendered )->toContain( '<script>' );
    expect( $rendered )->toContain( '<noscript>' );
    expect( $rendered )->toContain( 'GTM-ABC1234' );
} );

it( 'escapes container ID injection attempts in the head snippet', function (): void {
    config()->set( 'google-tag-manager.snippet.enabled', true );
    config()->set( 'google-tag-manager.snippet.container_id', "GTM-';alert('xss')//" );

    $renderer = app( SnippetRenderer::class );

    $head = $renderer->renderHead();

    // The single quote must be escaped so it can't close the JS string.
    expect( $head )->not->toContain( "GTM-';alert" );
    expect( $head )->toContain( "GTM-\\';alert" );
} );

it( 'renders the gtmSnippet Blade directive', function (): void {
    config()->set( 'google-tag-manager.snippet.enabled', true );
    config()->set( 'google-tag-manager.snippet.container_id', 'GTM-ABC1234' );

    $compiled = app( 'blade.compiler' )->compileString( '@gtmSnippet' );

    expect( $compiled )->toContain( 'SnippetRenderer' );
    expect( $compiled )->toContain( '->render()' );
} );
