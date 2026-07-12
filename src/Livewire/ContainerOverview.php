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
use ArtisanPackUI\GoogleTagManager\Livewire\Concerns\HandlesTagManagerRefresh;
use Illuminate\Contracts\View\View;
use Livewire\Component;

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
    use HandlesTagManagerRefresh;

    public string $accountId = '';

    public string $containerId = '';

    public ?string $workspaceId = null;

    public string $name = '';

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
        $this->accountId   = $accountId;
        $this->containerId = $containerId;
        $this->workspaceId = $workspaceId;

        $this->refresh();
    }

    public function refresh(): void
    {
        $this->runRefresh(
            fn ( GoogleConnection $connection ): ContainerOverviewData => app( ContainerOverviewFetcher::class )->fetch(
                $connection,
                $this->accountId,
                $this->containerId,
                $this->workspaceId,
            ),
            function ( ContainerOverviewData $data ): void {
                $this->applyData( $data );
            },
        );
    }

    public function render(): View
    {
        return view( 'google-tag-manager::livewire.container-overview' );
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
