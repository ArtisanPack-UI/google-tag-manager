<div class="ap-gtm-tag-list">
    @unless ($baseInstalled)
        <div class="ap-gtm-tag-list__missing-base" role="alert">
            <p>
                {{ __( 'The Tag Manager tag list requires the base google package. Install it with:' ) }}
            </p>
            <pre><code>composer require artisanpack-ui/google</code></pre>
        </div>
    @else
        <header class="ap-gtm-tag-list__header">
            <h2 class="ap-gtm-tag-list__title">{{ __( 'Tags' ) }}</h2>
            <button
                type="button"
                class="ap-gtm-tag-list__refresh"
                wire:click="refresh"
                wire:loading.attr="disabled"
            >
                <span wire:loading.remove wire:target="refresh">{{ __( 'Refresh' ) }}</span>
                <span wire:loading wire:target="refresh">{{ __( 'Loading…' ) }}</span>
            </button>
        </header>

        @if ($errorMessage)
            <div class="ap-gtm-tag-list__error" role="alert">
                {{ $errorMessage }}
            </div>
        @elseif (count( $visibleRows ) > 0)
            <table class="ap-gtm-tag-list__table">
                <thead>
                    <tr>
                        @foreach ([ 'name' => __( 'Name' ), 'type' => __( 'Type' ), 'status' => __( 'Status' ) ] as $column => $label)
                            <th scope="col">
                                <button
                                    type="button"
                                    class="ap-gtm-tag-list__sort"
                                    wire:click="sortByColumn('{{ $column }}')"
                                    aria-sort="{{ $sortBy === $column ? ( 'asc' === $sortDir ? 'ascending' : 'descending' ) : 'none' }}"
                                >
                                    {{ $label }}
                                    @if ($sortBy === $column)
                                        <span aria-hidden="true">{{ 'asc' === $sortDir ? '▲' : '▼' }}</span>
                                    @endif
                                </button>
                            </th>
                        @endforeach
                        <th scope="col">{{ __( 'Firing triggers' ) }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($visibleRows as $row)
                        <tr wire:key="tag-{{ $row['tagId'] }}">
                            <th scope="row">{{ $row['name'] }}</th>
                            <td><code>{{ $row['type'] }}</code></td>
                            <td>
                                <span class="ap-gtm-tag-list__status ap-gtm-tag-list__status--{{ $row['status'] }}">
                                    {{ 'paused' === $row['status'] ? __( 'Paused' ) : __( 'Active' ) }}
                                </span>
                            </td>
                            <td>
                                @if (count( $row['firingTriggers'] ) > 0)
                                    <ul class="ap-gtm-tag-list__triggers">
                                        @foreach ($row['firingTriggers'] as $trigger)
                                            <li wire:key="tag-{{ $row['tagId'] }}-trigger-{{ $trigger['id'] }}">
                                                {{ $trigger['name'] }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="ap-gtm-tag-list__empty-triggers">{{ __( 'None' ) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <nav class="ap-gtm-tag-list__pagination" aria-label="{{ __( 'Tags pagination' ) }}">
                <button
                    type="button"
                    wire:click="previousPage"
                    @if ($page <= 1) disabled @endif
                >{{ __( 'Previous' ) }}</button>
                <span>
                    {{ __( 'Page :current of :total', [ 'current' => $page, 'total' => $totalPages ] ) }}
                </span>
                <button
                    type="button"
                    wire:click="nextPage"
                    @if ($page >= $totalPages) disabled @endif
                >{{ __( 'Next' ) }}</button>
            </nav>
        @else
            <p class="ap-gtm-tag-list__empty">{{ __( 'No tags in this workspace yet.' ) }}</p>
        @endif
    @endunless
</div>
