<?php

/**
 * Container overview Livewire component.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\Livewire;

use ArtisanPackUI\Google\Models\GoogleConnection;
use ArtisanPackUI\GoogleTagManager\Api\ContainerOverviewData;
use ArtisanPackUI\GoogleTagManager\Api\ContainerOverviewFetcher;
use ArtisanPackUI\GoogleTagManager\Api\TagManagerClient;
use ArtisanPackUI\GoogleTagManager\Exceptions\ApiException;
use ArtisanPackUI\GoogleTagManager\Exceptions\BaseNotInstalledException;
use ArtisanPackUI\GoogleTagManager\Support\BaseInstalled;
use ArtisanPackUI\GoogleTagManager\Support\GoogleConnectionResolver;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

/**
 * Renders the container overview: name, public ID, workspace, counts of
 * tags/triggers/variables, and the last-published version header.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since 1.0.0
 */
class ContainerOverview extends Component
{
    public string $accountId = '';

    public string $containerId = '';

    public ?string $workspaceId = null;

    /**
     * The container name.
     */
    public string $name = '';

    /**
     * Public ID (e.g. "GTM-XXXXXXX").
     */
    public string $publicId = '';

    public string $workspaceName = '';

    public int $tagCount = 0;

    public int $triggerCount = 0;

    public int $variableCount = 0;

    public ?string $latestVersionName = null;

    public ?string $latestVersionId = null;

    public bool $hasData = false;

    public ?string $errorMessage = null;

    public bool $baseInstalled = true;

    public function mount( string $accountId, string $containerId, ?string $workspaceId = null ): void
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
            $fetcher = new ContainerOverviewFetcher( $client );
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
        return view( 'google-tag-manager::livewire.container-overview' );
    }

    protected function resolveConnection(): ?GoogleConnection
    {
        return app( GoogleConnectionResolver::class )->forUser( auth()->user() );
    }

    protected function applyData( ContainerOverviewData $data ): void
    {
        $this->name              = $data->container->name;
        $this->publicId          = $data->container->publicId;
        $this->workspaceName     = $data->workspace->name;
        $this->tagCount          = $data->tagCount;
        $this->triggerCount      = $data->triggerCount;
        $this->variableCount     = $data->variableCount;
        $this->latestVersionName = $data->latestVersion?->name;
        $this->latestVersionId   = $data->latestVersion?->containerVersionId;
        $this->hasData           = true;
    }
}
