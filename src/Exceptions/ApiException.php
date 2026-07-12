<?php

/**
 * Exception raised when a Tag Manager API request fails.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Wraps low-level HTTP or configuration failures encountered while
 * talking to the Tag Manager API into a single typed exception callers
 * can catch and surface to their users.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class ApiException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        public readonly ?int $status = null,
    ) {
        parent::__construct( $message, $code, $previous );
    }

    /**
     * Raised when a required configuration value is missing.
     *
     * @since 1.0.0
     */
    public static function missingConfiguration( string $key ): self
    {
        return new self( __( 'Tag Manager configuration ":key" is missing.', [ 'key' => $key ] ) );
    }

    /**
     * Raised when the caller supplied a workspace ID that does not exist
     * in the container.
     *
     * @since 1.0.0
     */
    public static function unknownWorkspace( string $workspaceId ): self
    {
        return new self( __( 'Workspace ":id" was not found in this container.', [ 'id' => $workspaceId ] ) );
    }

    /**
     * Raised when no connected Google account is available to authenticate
     * the request.
     *
     * @since 1.0.0
     */
    public static function missingConnection(): self
    {
        return new self( __( 'No connected Google account was resolved for the Tag Manager request.' ) );
    }

    /**
     * Raised when the Tag Manager API returned a non-2xx response.
     *
     * @since 1.0.0
     */
    public static function apiError( int $status, string $body ): self
    {
        return new self(
            __( 'Tag Manager API returned an error (status :status): :body', [
                'status' => $status,
                'body'   => $body,
            ] ),
            status: $status,
        );
    }

    /**
     * Raised when the OAuth token could not be refreshed / is no longer
     * valid — surfaced separately so callers can prompt the user to
     * reconnect the Google account instead of blaming the API.
     *
     * @since 1.0.0
     */
    public static function authenticationFailed( Throwable $previous ): self
    {
        return new self(
            __( 'Reconnect your Google account to continue viewing Tag Manager data.' ),
            0,
            $previous,
        );
    }

    /**
     * Raised when the API call itself could not be delivered
     * (connection refused, DNS failure, timeout).
     *
     * @since 1.0.0
     */
    public static function transportFailure( Throwable $previous ): self
    {
        return new self(
            __( 'Could not reach the Tag Manager API: :message', [ 'message' => $previous->getMessage() ] ),
            0,
            $previous,
        );
    }
}
