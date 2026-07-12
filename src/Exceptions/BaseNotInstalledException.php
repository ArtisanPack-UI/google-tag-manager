<?php

/**
 * Exception thrown when the google base package is required but absent.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Exceptions;

use RuntimeException;

/**
 * Thrown by the API client when the `artisanpack-ui/google` base package
 * is not installed. Catching this exception lets callers show a clear
 * install/upgrade message instead of a class-not-found fatal.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class BaseNotInstalledException extends RuntimeException
{
    /**
     * Build a helpful default message pointing at the missing dependency.
     *
     * @since 1.0.0
     */
    public static function forApi(): self
    {
        return new self( __( 'The artisanpack-ui/google base package is required for Tag Manager API calls. Install it with `composer require artisanpack-ui/google` to enable server-side features.' ) );
    }
}
