<?php

declare( strict_types=1 );

/*
 * The CMS-framework wrapper classes DECLARE `implements
 * AdminWidgetInterface` at class-definition time. When the CMS
 * framework is not installed the interface is missing, so referencing
 * either wrapper via `use` or an unqualified type-hint would fatal
 * before the test could even skip. We resolve them via string
 * literals inside the test body and skip when the interface is not
 * autoloadable — matching how the ServiceProvider guards
 * registration in the real boot flow.
 */

beforeEach( function (): void {
    if ( ! interface_exists( 'ArtisanPackUI\\CMSFramework\\Modules\\AdminWidgets\\Contracts\\AdminWidgetInterface' ) ) {
        $this->markTestSkipped( 'cms-framework not installed in this test environment' );
    }
} );

it( 'implements the AdminWidget contract on both wrapper widgets', function (): void {
    expect( is_subclass_of( 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\ContainerOverviewWidget', 'ArtisanPackUI\\CMSFramework\\Modules\\AdminWidgets\\Contracts\\AdminWidgetInterface' ) )->toBeTrue()
        ->and( is_subclass_of( 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\TagListWidget', 'ArtisanPackUI\\CMSFramework\\Modules\\AdminWidgets\\Contracts\\AdminWidgetInterface' ) )->toBeTrue();
} );

it( 'extends the underlying Livewire components so they render the same UI', function (): void {
    expect( is_subclass_of( 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\ContainerOverviewWidget', 'ArtisanPackUI\\GoogleTagManager\\Livewire\\ContainerOverview' ) )->toBeTrue()
        ->and( is_subclass_of( 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\TagListWidget', 'ArtisanPackUI\\GoogleTagManager\\Livewire\\TagList' ) )->toBeTrue();
} );

it( 'mounts both widgets with no arguments and skips the initial refresh', function (): void {
    $overviewClass = 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\ContainerOverviewWidget';
    $tagListClass  = 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\TagListWidget';

    $overview = new $overviewClass();
    $overview->mount();
    expect( $overview->accountId )->toBe( '' )
        ->and( $overview->containerId )->toBe( '' )
        ->and( $overview->hasData )->toBeFalse();

    $tagList = new $tagListClass();
    $tagList->mount();
    expect( $tagList->accountId )->toBe( '' )
        ->and( $tagList->containerId )->toBe( '' )
        ->and( $tagList->workspaceId )->toBe( '' )
        ->and( $tagList->rows )->toBe( [] );
} );

it( 'exposes widget info with a title, description, capability, and default options for both widgets', function (): void {
    $overview = ( 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\ContainerOverviewWidget' )::getWidgetInfo();
    $tagList  = ( 'ArtisanPackUI\\GoogleTagManager\\CmsFramework\\TagListWidget' )::getWidgetInfo();

    expect( $overview )->toHaveKeys( [ 'title', 'description', 'capability', 'default_options' ] )
        ->and( $overview['default_options'] )->toMatchArray( [ 'accountId' => null, 'containerId' => null, 'workspaceId' => null ] );

    expect( $tagList )->toHaveKeys( [ 'title', 'description', 'capability', 'default_options' ] )
        ->and( $tagList['default_options'] )->toMatchArray( [ 'accountId' => null, 'containerId' => null, 'workspaceId' => null, 'perPage' => 10 ] );
} );
