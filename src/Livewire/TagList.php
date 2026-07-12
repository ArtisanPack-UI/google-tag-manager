<?php

/**
 * Tag list Livewire component.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Livewire;

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Api\TagListData;
use ArtisanPackUI\GoogleTagManager\Api\TagListFetcher;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Exceptions\BaseNotInstalledException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

/**
 * Renders the tag list for a workspace: name, type, firing triggers,
 * and status. Includes client-side column sort and pagination over the
 * server-fetched rows.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class TagList extends Component
{
    public string $accountId = '';

    public string $containerId = '';

    public string $workspaceId = '';

    public string $sortBy = 'name';

    public string $sortDir = 'asc';

    public int $perPage = 10;

    public int $page = 1;

    /**
     * @var list<array{
     *     tagId: string,
     *     name: string,
     *     type: string,
     *     status: string,
     *     firingTriggers: list<array{id: string, name: string}>,
     *     blockingTriggers: list<array{id: string, name: string}>,
     * }>
     */
    public array $rows = [];

    public ?string $errorMessage = null;

    public bool $baseInstalled = true;

    public function mount( string $accountId, string $containerId, string $workspaceId ): void
    {
        $this->accountId     = $accountId;
        $this->containerId   = $containerId;
        $this->workspaceId   = $workspaceId;
        $this->baseInstalled = BaseInstalled::check();

        if ( ! $this->baseInstalled ) {
            return;
        }

        $this->refresh();
    }

    public function sortByColumn( string $column ): void
    {
        $allowed = [ 'name', 'type', 'status' ];

        if ( ! in_array( $column, $allowed, true ) ) {
            return;
        }

        if ( $this->sortBy === $column ) {
            $this->sortDir = 'asc' === $this->sortDir ? 'desc' : 'asc';
        } else {
            $this->sortBy  = $column;
            $this->sortDir = 'asc';
        }

        $this->page = 1;
    }

    public function nextPage(): void
    {
        $totalPages = $this->totalPages();

        if ( $this->page < $totalPages ) {
            $this->page++;
        }
    }

    public function previousPage(): void
    {
        if ( $this->page > 1 ) {
            $this->page--;
        }
    }

    public function refresh(): void
    {
        $this->errorMessage = null;

        if ( ! BaseInstalled::check() ) {
            $this->baseInstalled = false;

            return;
        }

        try {
            $connection = $this->resolveConnection();

            if ( null === $connection ) {
                $this->errorMessage = __( 'Connect a Google account to view Tag Manager data.' );

                return;
            }

            /** @var TagManagerClient $client */
            $client  = app( TagManagerClient::class );
            $fetcher = new TagListFetcher( $client );
            $data    = $fetcher->fetch( $connection, $this->accountId, $this->containerId, $this->workspaceId );

            $this->applyData( $data );
        } catch ( BaseNotInstalledException ) {
            $this->baseInstalled = false;
        } catch ( ApiException $e ) {
            $this->errorMessage = $e->getMessage();
        } catch ( Throwable $e ) {
            $this->errorMessage = __( 'Could not load Tag Manager data: :message', [ 'message' => $e->getMessage() ] );
        }
    }

    public function render(): View
    {
        return view( 'google-tag-manager::livewire.tag-list', [
            'visibleRows' => $this->visibleRows(),
            'totalPages'  => $this->totalPages(),
        ] );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function visibleRows(): array
    {
        $sorted = $this->sortRows( $this->rows );
        $offset = ( $this->page - 1 ) * $this->perPage;

        return array_slice( $sorted, $offset, $this->perPage );
    }

    protected function totalPages(): int
    {
        return max( 1, (int) ceil( count( $this->rows ) / max( 1, $this->perPage ) ) );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     *
     * @return list<array<string, mixed>>
     */
    protected function sortRows( array $rows ): array
    {
        $column = $this->sortBy;
        $dir    = 'asc' === $this->sortDir ? 1 : -1;

        usort( $rows, static function ( array $a, array $b ) use ( $column, $dir ): int {
            $left  = (string) ( $a[ $column ] ?? '' );
            $right = (string) ( $b[ $column ] ?? '' );

            return strnatcasecmp( $left, $right ) * $dir;
        } );

        return array_values( $rows );
    }

    protected function resolveConnection(): ?GoogleConnection
    {
        return app( GoogleConnectionResolver::class )->forUser( auth()->user() );
    }

    protected function applyData( TagListData $data ): void
    {
        $this->rows = $data->toArray()['tags'];
    }
}
