<?php

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\Google\Tokens\TokenManager;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend( Tests\TestCase::class )
    ->in( 'Feature' );

pest()->extend( Tests\TestCase::class )
    ->in( 'Unit' );

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend( 'toBeOne', function () {
    return $this->toBe( 1 );
} );

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

if ( ! function_exists( 'makeGtmStubTokenManager' ) ) {
    /**
     * Returns a TokenManager anonymous stub that yields the given token
     * regardless of the connection passed in.
     */
    function makeGtmStubTokenManager( string $token ): TokenManager
    {
        return new class( $token ) extends TokenManager {
            public function __construct( private string $token )
            {
            }

            public function getValidAccessToken( GoogleConnection $connection ): string
            {
                return $this->token;
            }
        };
    }
}

if ( ! function_exists( 'makeGtmThrowingTokenManager' ) ) {
    function makeGtmThrowingTokenManager( Throwable $exception ): TokenManager
    {
        return new class( $exception ) extends TokenManager {
            public function __construct( private Throwable $exception )
            {
            }

            public function getValidAccessToken( GoogleConnection $connection ): string
            {
                throw $this->exception;
            }
        };
    }
}

if ( ! function_exists( 'makeGtmConnectedConnection' ) ) {
    function makeGtmConnectedConnection(): GoogleConnection
    {
        $connection                 = new GoogleConnection();
        $connection->id             = 1;
        $connection->user_id        = 1;
        $connection->google_user_id = 'test-user';
        $connection->email          = 'test@example.com';
        $connection->status         = GoogleConnection::STATUS_CONNECTED;
        $connection->exists         = true;

        return $connection;
    }
}
