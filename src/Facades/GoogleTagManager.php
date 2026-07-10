<?php

/**
 * GoogleTagManager Facade.
 *
 * Provides static access to the GoogleTagManager class.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * GoogleTagManager Facade.
 *
 * @see \ArtisanPackUI\GoogleTagManager\GoogleTagManager
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */
class GoogleTagManager extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @since 1.0.0
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return 'google-tag-manager';
    }
}
