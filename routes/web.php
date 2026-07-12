<?php

/**
 * GoogleTagManager package HTTP routes.
 *
 * Backs the React and Vue components. Loaded from the service provider
 * under the configurable route prefix so host apps can move / disable
 * them without editing the package.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

use ArtisanPackUI\GoogleTagManager\Http\Controllers\ContainerOverviewController;
use ArtisanPackUI\GoogleTagManager\Http\Controllers\TagListController;
use Illuminate\Support\Facades\Route;

Route::get( 'container-overview', ContainerOverviewController::class )
    ->name( 'google-tag-manager.container-overview' );

Route::get( 'tags', TagListController::class )
    ->name( 'google-tag-manager.tags' );
