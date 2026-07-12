<?php

/**
 * CMS framework AdminWidget wrapper for the GTM tag list component.
 *
 * @package    ArtisanPack_UI
 * @subpackage GoogleTagManager
 *
 * @since      1.0.0
 */

declare( strict_types=1 );

namespace ArtisanPackUI\GoogleTagManager\CmsFramework;

use ArtisanPackUI\CMSFramework\Modules\AdminWidgets\Contracts\AdminWidgetInterface;
use ArtisanPackUI\GoogleTagManager\Livewire\TagList;

/**
 * Registers the GTM tag list surface as an admin dashboard widget for
 * the `artisanpack-ui/cms-framework` package.
 *
 * See {@see ContainerOverviewWidget} for the class-loading contract.
 *
 * @since 1.0.0
 */
class TagListWidget extends TagList implements AdminWidgetInterface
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
            'title'           => __( 'Google Tag Manager tags' ),
            'description'     => __( 'Tag list for a workspace: name, type, firing triggers, and status, with sort and pagination.' ),
            'capability'      => 'view_tag_manager',
            'default_options' => [
                'accountId'   => '',
                'containerId' => '',
                'workspaceId' => '',
                'perPage'     => 10,
            ],
        ];
    }

    /**
     * Override the parent's mount() to give the CMS AdminWidgetManager an
     * all-optional signature. See {@see ContainerOverviewWidget::mount()}
     * for the rationale.
     *
     * @since 1.0.0
     */
    public function mount( string $accountId = '', string $containerId = '', string $workspaceId = '' ): void
    {
        $this->accountId   = $accountId;
        $this->containerId = $containerId;
        $this->workspaceId = $workspaceId;

        if ( '' !== $accountId && '' !== $containerId && '' !== $workspaceId ) {
            $this->refresh();
        }
    }
}
