<?php

/**
 * CMS framework AdminWidget wrapper for the GTM container overview component.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\CmsFramework;

use ArtisanPackUI\CMSFramework\Modules\AdminWidgets\Contracts\AdminWidgetInterface;
use ArtisanPackUI\GoogleTagManager\Livewire\ContainerOverview;

/**
 * Registers the GTM container overview surface as an admin dashboard
 * widget for the `artisanpack-ui/cms-framework` package.
 *
 * Extends the underlying Livewire component so the widget renders
 * exactly the same UI when instantiated by the AdminWidgetManager and
 * dropped into the CMS admin dashboard.
 *
 * This class only loads when the CMS framework is installed — the
 * service provider guards registration with `interface_exists` on the
 * contract so apps without the CMS framework never see this class.
 *
 * @since 1.0.0
 */
class ContainerOverviewWidget extends ContainerOverview implements AdminWidgetInterface
{
    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     capability?: string,
     *     default_options?: array<string, mixed>
     * }
     */
    public static function getWidgetInfo(): array
    {
        return [
            'title'           => __( 'Google Tag Manager container overview' ),
            'description'     => __( 'Container name, public ID, workspace, tag/trigger/variable counts, and the latest published version.' ),
            'capability'      => 'view_tag_manager',
            'default_options' => [
                'accountId'   => '',
                'containerId' => '',
                'workspaceId' => null,
            ],
        ];
    }

    /**
     * Override the parent's mount() to give the CMS AdminWidgetManager an
     * all-optional signature. The dashboard mounts widgets by class name
     * with no explicit props; without this override the parent's required
     * `string` params fatal on instantiation.
     *
     * Skips the initial refresh when account or container IDs are empty
     * so an unconfigured widget renders its configuration prompt rather
     * than triggering an API call with blank IDs.
     *
     * @since 1.0.0
     */
    public function mount( string $accountId = '', string $containerId = '', ?string $workspaceId = null ): void
    {
        $this->accountId   = $accountId;
        $this->containerId = $containerId;
        $this->workspaceId = $workspaceId;

        if ( '' !== $accountId && '' !== $containerId ) {
            $this->refresh();
        }
    }
}
