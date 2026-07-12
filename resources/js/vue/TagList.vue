<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import {
    fetchGtmTagList,
    GtmTagListError,
    type FetchTagListOptions,
    type GtmTag,
    type GtmTagListData,
} from '../shared/tag-list'

type SortColumn = 'name' | 'type' | 'status'
type SortDirection = 'asc' | 'desc'

const props = withDefaults(
    defineProps<{
        accountId: string
        containerId: string
        workspaceId: string
        baseUrl?: string
        fetchImpl?: FetchTagListOptions['fetchImpl']
        perPage?: number
    }>(),
    { perPage: 10 },
)

const data = ref<GtmTagListData | null>(null)
const errorMessage = ref<string | null>(null)
const errorCode = ref<string | null>(null)
const loading = ref(false)
const sortColumn = ref<SortColumn>('name')
const sortDirection = ref<SortDirection>('asc')
const page = ref(1)

let controller: AbortController | null = null

async function load(): Promise<void> {
    controller?.abort()
    controller = new AbortController()
    const signal = controller.signal

    loading.value = true
    errorMessage.value = null
    errorCode.value = null

    try {
        const result = await fetchGtmTagList({
            accountId: props.accountId,
            containerId: props.containerId,
            workspaceId: props.workspaceId,
            baseUrl: props.baseUrl,
            fetchImpl: props.fetchImpl,
            signal,
        })
        if (!signal.aborted) {
            data.value = result
            page.value = 1
        }
    } catch (e) {
        if (signal.aborted) return
        if (e instanceof GtmTagListError) {
            errorCode.value = e.code
            errorMessage.value = e.message
        } else if (e instanceof Error) {
            errorMessage.value = e.message
        }
    } finally {
        if (!signal.aborted) {
            loading.value = false
        }
    }
}

onMounted(load)

watch(
    () => [props.accountId, props.containerId, props.workspaceId, props.baseUrl],
    load,
)

onUnmounted(() => controller?.abort())

const sortedTags = computed<GtmTag[]>(() => {
    const tags = data.value?.tags ?? []
    const modifier = sortDirection.value === 'asc' ? 1 : -1
    const column = sortColumn.value
    return [...tags].sort(
        (a, b) => a[column].localeCompare(b[column], undefined, { sensitivity: 'base' }) * modifier,
    )
})

const totalPages = computed(() => Math.max(1, Math.ceil(sortedTags.value.length / props.perPage)))

const visibleTags = computed(() =>
    sortedTags.value.slice((page.value - 1) * props.perPage, page.value * props.perPage),
)

function toggleSort(column: SortColumn): void {
    if (sortColumn.value === column) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'
    } else {
        sortColumn.value = column
        sortDirection.value = 'asc'
    }
    page.value = 1
}

function columnLabel(column: SortColumn): string {
    switch (column) {
        case 'name':
            return 'Name'
        case 'type':
            return 'Type'
        case 'status':
            return 'Status'
    }
}
</script>

<template>
    <div v-if="errorCode === 'base_not_installed'" class="ap-gtm-tag-list__missing-base" role="alert">
        <p>{{ errorMessage }}</p>
        <pre><code>composer require artisanpack-ui/google</code></pre>
    </div>
    <div v-else class="ap-gtm-tag-list">
        <header class="ap-gtm-tag-list__header">
            <h2 class="ap-gtm-tag-list__title">Tags</h2>
            <button
                type="button"
                class="ap-gtm-tag-list__refresh"
                :disabled="loading"
                @click="load"
            >
                {{ loading ? 'Loading…' : 'Refresh' }}
            </button>
        </header>

        <div v-if="errorMessage" class="ap-gtm-tag-list__error" role="alert">
            {{ errorMessage }}
        </div>
        <template v-else-if="visibleTags.length > 0">
            <table class="ap-gtm-tag-list__table">
                <thead>
                    <tr>
                        <th v-for="column in (['name', 'type', 'status'] as SortColumn[])" :key="column" scope="col">
                            <button
                                type="button"
                                class="ap-gtm-tag-list__sort"
                                :aria-sort="
                                    sortColumn === column
                                        ? sortDirection === 'asc'
                                            ? 'ascending'
                                            : 'descending'
                                        : 'none'
                                "
                                @click="toggleSort(column)"
                            >
                                {{ columnLabel(column) }}
                                <span v-if="sortColumn === column" aria-hidden="true">
                                    {{ sortDirection === 'asc' ? '▲' : '▼' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col">Firing triggers</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="tag in visibleTags" :key="tag.tagId">
                        <th scope="row">{{ tag.name }}</th>
                        <td><code>{{ tag.type }}</code></td>
                        <td>
                            <span
                                class="ap-gtm-tag-list__status"
                                :class="`ap-gtm-tag-list__status--${tag.status}`"
                            >
                                {{ tag.status === 'paused' ? 'Paused' : 'Active' }}
                            </span>
                        </td>
                        <td>
                            <ul v-if="tag.firingTriggers.length > 0" class="ap-gtm-tag-list__triggers">
                                <li v-for="trigger in tag.firingTriggers" :key="trigger.id">
                                    {{ trigger.name }}
                                </li>
                            </ul>
                            <span v-else class="ap-gtm-tag-list__empty-triggers">None</span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <nav class="ap-gtm-tag-list__pagination" aria-label="Tags pagination">
                <button type="button" :disabled="page <= 1" @click="page = Math.max(1, page - 1)">
                    Previous
                </button>
                <span>Page {{ page }} of {{ totalPages }}</span>
                <button
                    type="button"
                    :disabled="page >= totalPages"
                    @click="page = Math.min(totalPages, page + 1)"
                >
                    Next
                </button>
            </nav>
        </template>
        <p v-else class="ap-gtm-tag-list__empty">No tags in this workspace yet.</p>
    </div>
</template>
