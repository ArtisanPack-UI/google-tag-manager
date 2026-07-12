<?php

/**
 * Tag Manager API client wrapper.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Api;

use ArtisanPackUI\Google\Exceptions\TokenRefreshException;
use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\Google\Tokens\TokenManager;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Exceptions\BaseNotInstalledException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;

/**
 * Read-only server-side client for the Tag Manager API v2.
 *
 * Wraps the base google package's TokenManager for authentication and
 * returns typed DTOs instead of raw JSON. Read paths cover accounts,
 * containers, workspaces, tags, triggers, variables, and the latest
 * container version header for surface UIs to render.
 *
 * Callers should catch {@see ApiException} for API/config errors and
 * {@see BaseNotInstalledException} for the case where the base package
 * is missing.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class TagManagerClient
{
    public function __construct(
        protected ConfigRepository $config,
        protected HttpFactory $http,
        protected ?TokenManager $tokens = null,
        protected ?CacheRepository $cache = null,
    ) {
    }

    /**
     * Whether the API surface is usable in the current environment.
     *
     * @since 1.0.0
     */
    public function isAvailable(): bool
    {
        return BaseInstalled::check() && null !== $this->tokens;
    }

    /**
     * List all Tag Manager accounts the connected user can read.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return list<AccountData>
     */
    public function listAccounts( GoogleConnection $connection ): array
    {
        return $this->paginate(
            $connection,
            'accounts',
            'account',
            static fn ( array $row ): AccountData => AccountData::fromArray( $row ),
        );
    }

    /**
     * Fetch a single account by its numeric ID.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     */
    public function getAccount( GoogleConnection $connection, string $accountId ): AccountData
    {
        $path = sprintf( 'accounts/%s', rawurlencode( $accountId ) );

        return AccountData::fromArray( $this->get( $connection, $path, [] ) );
    }

    /**
     * List all containers under an account.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return list<ContainerData>
     */
    public function listContainers( GoogleConnection $connection, string $accountId ): array
    {
        $path = sprintf( 'accounts/%s/containers', rawurlencode( $accountId ) );

        return $this->paginate(
            $connection,
            $path,
            'container',
            static fn ( array $row ): ContainerData => ContainerData::fromArray( $row ),
        );
    }

    /**
     * Fetch a single container by its numeric ID.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     */
    public function getContainer( GoogleConnection $connection, string $accountId, string $containerId ): ContainerData
    {
        $path = sprintf( 'accounts/%s/containers/%s', rawurlencode( $accountId ), rawurlencode( $containerId ) );

        return ContainerData::fromArray( $this->get( $connection, $path, [] ) );
    }

    /**
     * List workspaces under a container.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return list<WorkspaceData>
     */
    public function listWorkspaces( GoogleConnection $connection, string $accountId, string $containerId ): array
    {
        $path = sprintf(
            'accounts/%s/containers/%s/workspaces',
            rawurlencode( $accountId ),
            rawurlencode( $containerId ),
        );

        return $this->paginate(
            $connection,
            $path,
            'workspace',
            static fn ( array $row ): WorkspaceData => WorkspaceData::fromArray( $row ),
        );
    }

    /**
     * List tags under a workspace.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return list<TagData>
     */
    public function listTags( GoogleConnection $connection, string $accountId, string $containerId, string $workspaceId ): array
    {
        $path = sprintf(
            'accounts/%s/containers/%s/workspaces/%s/tags',
            rawurlencode( $accountId ),
            rawurlencode( $containerId ),
            rawurlencode( $workspaceId ),
        );

        return $this->paginate(
            $connection,
            $path,
            'tag',
            static fn ( array $row ): TagData => TagData::fromArray( $row ),
        );
    }

    /**
     * List triggers under a workspace.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return list<TriggerData>
     */
    public function listTriggers( GoogleConnection $connection, string $accountId, string $containerId, string $workspaceId ): array
    {
        $path = sprintf(
            'accounts/%s/containers/%s/workspaces/%s/triggers',
            rawurlencode( $accountId ),
            rawurlencode( $containerId ),
            rawurlencode( $workspaceId ),
        );

        return $this->paginate(
            $connection,
            $path,
            'trigger',
            static fn ( array $row ): TriggerData => TriggerData::fromArray( $row ),
        );
    }

    /**
     * List variables under a workspace.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return list<VariableData>
     */
    public function listVariables( GoogleConnection $connection, string $accountId, string $containerId, string $workspaceId ): array
    {
        $path = sprintf(
            'accounts/%s/containers/%s/workspaces/%s/variables',
            rawurlencode( $accountId ),
            rawurlencode( $containerId ),
            rawurlencode( $workspaceId ),
        );

        return $this->paginate(
            $connection,
            $path,
            'variable',
            static fn ( array $row ): VariableData => VariableData::fromArray( $row ),
        );
    }

    /**
     * Fetch the latest published version header for a container. Returns
     * null when the container has never been published.
     *
     * @since 1.0.0
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     */
    public function latestVersionHeader( GoogleConnection $connection, string $accountId, string $containerId ): ?ContainerVersionHeaderData
    {
        $path = sprintf(
            'accounts/%s/containers/%s/version_headers:latest',
            rawurlencode( $accountId ),
            rawurlencode( $containerId ),
        );

        try {
            $body = $this->get( $connection, $path, [] );
        } catch ( ApiException $e ) {
            // A container with no published version returns 404 for the
            // version_headers:latest endpoint. Callers should see "no
            // published version" as data, not an error. Match on the
            // typed status field so translated messages do not break
            // the fallback.
            if ( 404 === $e->status ) {
                return null;
            }

            throw $e;
        }

        if ( [] === $body ) {
            return null;
        }

        return ContainerVersionHeaderData::fromArray( $body );
    }

    /**
     * Execute a list GET and follow `nextPageToken` until the API stops
     * paginating, mapping each raw row through the supplied factory.
     *
     * @since 1.0.0
     *
     * @template T
     *
     * @param  callable(array<string, mixed>): T  $factory
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return list<T>
     */
    protected function paginate( GoogleConnection $connection, string $path, string $rootKey, callable $factory ): array
    {
        $results   = [];
        $pageToken = null;

        do {
            $query = null === $pageToken ? [] : [ 'pageToken' => $pageToken ];
            $body  = $this->get( $connection, $path, $query );
            $rows  = is_array( $body[ $rootKey ] ?? null ) ? $body[ $rootKey ] : [];

            foreach ( $rows as $row ) {
                if ( is_array( $row ) ) {
                    $results[] = $factory( $row );
                }
            }

            $nextToken = $body['nextPageToken'] ?? null;
            $pageToken = is_string( $nextToken ) && '' !== $nextToken ? $nextToken : null;
        } while ( null !== $pageToken );

        return $results;
    }

    /**
     * Execute a cached GET against the Tag Manager API and return the
     * decoded JSON body.
     *
     * @since 1.0.0
     *
     * @param  array<string, int|string>  $query
     *
     * @throws ApiException
     * @throws BaseNotInstalledException
     *
     * @return array<string, mixed>
     */
    protected function get( GoogleConnection $connection, string $path, array $query = [] ): array
    {
        $this->ensureBaseInstalled();

        if ( null === $this->tokens ) {
            throw BaseNotInstalledException::forApi();
        }

        $cacheKey = $this->cacheKey( $connection, $path, $query );
        $cacheTtl = (int) $this->config->get( 'google-tag-manager.api.cache_ttl', 0 );

        if ( $cacheTtl > 0 && null !== $this->cache && $this->cache->has( $cacheKey ) ) {
            $cached = $this->cache->get( $cacheKey );

            if ( is_array( $cached ) ) {
                return $cached;
            }
        }

        try {
            $accessToken = $this->tokens->getValidAccessToken( $connection );
        } catch ( TokenRefreshException $e ) {
            throw ApiException::authenticationFailed( $e );
        }

        $baseUrl = (string) $this->config->get(
            'google-tag-manager.api.base_url',
            'https://www.googleapis.com/tagmanager/v2',
        );

        $endpoint = sprintf( '%s/%s', rtrim( $baseUrl, '/' ), ltrim( $path, '/' ) );

        // Fall back to 30s when the config value is missing, null, or non-positive.
        // Guzzle treats timeout(0) as "no timeout" — a stray `env('GTM_TIMEOUT')`
        // with the var unset would otherwise hang the worker on a stuck endpoint.
        $timeoutRaw = $this->config->get( 'google-tag-manager.api.timeout', 30 );
        $timeout    = is_numeric( $timeoutRaw ) && (int) $timeoutRaw > 0 ? (int) $timeoutRaw : 30;

        try {
            $response = $this->http
                ->timeout( $timeout )
                ->withToken( $accessToken )
                ->acceptJson()
                ->get( $endpoint, $query );
        } catch ( ConnectionException $e ) {
            throw ApiException::transportFailure( $e );
        }

        if ( ! $response->successful() ) {
            throw ApiException::apiError( $response->status(), (string) $response->body() );
        }

        $body = $response->json();
        $body = is_array( $body ) ? $body : [];

        if ( $cacheTtl > 0 && null !== $this->cache ) {
            $this->cache->put( $cacheKey, $body, $cacheTtl );
        }

        return $body;
    }

    /**
     * Deterministic cache key for a (connection, path, query) tuple. The
     * connection identity is included so distinct users cannot see each
     * other's cached rows.
     *
     * @since 1.0.0
     *
     * @param  array<string, int|string>  $query
     */
    protected function cacheKey( GoogleConnection $connection, string $path, array $query ): string
    {
        $connectionId = (string) ( $connection->getKey() ?? $connection->google_user_id ?? 'anon' );
        $hash         = hash( 'sha256', $path . '|' . $connectionId . '|' . json_encode( $query ) );

        return 'google-tag-manager:get:' . $hash;
    }

    /**
     * Throw when the base package's public surface is not loadable.
     *
     * @since 1.0.0
     */
    protected function ensureBaseInstalled(): void
    {
        if ( ! BaseInstalled::check() ) {
            throw BaseNotInstalledException::forApi();
        }
    }
}
