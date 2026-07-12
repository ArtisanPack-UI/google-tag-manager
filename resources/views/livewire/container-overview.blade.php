<div class="ap-gtm-container-overview">
    @unless ($baseInstalled)
        <div class="ap-gtm-container-overview__missing-base" role="alert">
            <p>
                {{ __( 'The Tag Manager container overview requires the base google package. Install it with:' ) }}
            </p>
            <pre><code>composer require artisanpack-ui/google</code></pre>
        </div>
    @else
        <header class="ap-gtm-container-overview__header">
            <h2 class="ap-gtm-container-overview__title">{{ __( 'Container overview' ) }}</h2>
            <button
                type="button"
                class="ap-gtm-container-overview__refresh"
                wire:click="refresh"
                wire:loading.attr="disabled"
            >
                <span wire:loading.remove wire:target="refresh">{{ __( 'Refresh' ) }}</span>
                <span wire:loading wire:target="refresh">{{ __( 'Loading…' ) }}</span>
            </button>
        </header>

        @if ($errorMessage)
            <div class="ap-gtm-container-overview__error" role="alert">
                {{ $errorMessage }}
            </div>
        @elseif (! $hasData)
            <p class="ap-gtm-container-overview__empty">{{ __( 'No container data yet.' ) }}</p>
        @else
            <dl class="ap-gtm-container-overview__meta">
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>{{ __( 'Name' ) }}</dt>
                    <dd>{{ $name }}</dd>
                </div>
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>{{ __( 'Public ID' ) }}</dt>
                    <dd><code>{{ $publicId }}</code></dd>
                </div>
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>{{ __( 'Workspace' ) }}</dt>
                    <dd>{{ $workspaceName }}</dd>
                </div>
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>{{ __( 'Last published version' ) }}</dt>
                    <dd>
                        @if ($latestVersionName || $latestVersionId)
                            {{ $latestVersionName ?: __( 'Version :id', [ 'id' => $latestVersionId ] ) }}
                        @else
                            {{ __( 'Never published' ) }}
                        @endif
                    </dd>
                </div>
            </dl>

            <dl class="ap-gtm-container-overview__counts">
                <div class="ap-gtm-container-overview__tile">
                    <dt>{{ __( 'Tags' ) }}</dt>
                    <dd>{{ number_format( $tagCount ) }}</dd>
                </div>
                <div class="ap-gtm-container-overview__tile">
                    <dt>{{ __( 'Triggers' ) }}</dt>
                    <dd>{{ number_format( $triggerCount ) }}</dd>
                </div>
                <div class="ap-gtm-container-overview__tile">
                    <dt>{{ __( 'Variables' ) }}</dt>
                    <dd>{{ number_format( $variableCount ) }}</dd>
                </div>
            </dl>
        @endif
    @endunless
</div>
