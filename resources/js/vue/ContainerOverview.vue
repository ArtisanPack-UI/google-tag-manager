<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue'
import {
    fetchGtmContainerOverview,
    GtmContainerOverviewError,
    type FetchContainerOverviewOptions,
    type GtmContainerOverviewData,
} from '../shared/container-overview'

const props = withDefaults(
    defineProps<{
        accountId: string
        containerId: string
        workspaceId?: string | null
        baseUrl?: string
        fetchImpl?: FetchContainerOverviewOptions['fetchImpl']
    }>(),
    { workspaceId: null },
)

const data = ref<GtmContainerOverviewData | null>(null)
const errorMessage = ref<string | null>(null)
const errorCode = ref<string | null>(null)
const loading = ref(false)

let controller: AbortController | null = null

async function load(): Promise<void> {
    controller?.abort()
    controller = new AbortController()
    const signal = controller.signal

    loading.value = true
    errorMessage.value = null
    errorCode.value = null

    try {
        const result = await fetchGtmContainerOverview({
            accountId: props.accountId,
            containerId: props.containerId,
            workspaceId: props.workspaceId,
            baseUrl: props.baseUrl,
            fetchImpl: props.fetchImpl,
            signal,
        })
        if (!signal.aborted) {
            data.value = result
        }
    } catch (e) {
        if (signal.aborted) return
        if (e instanceof GtmContainerOverviewError) {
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

function versionLabel(version: GtmContainerOverviewData['latestVersion']): string {
    if (!version) {
        return 'Never published'
    }
    return version.name || `Version ${version.containerVersionId}`
}
</script>

<template>
    <div v-if="errorCode === 'base_not_installed'" class="ap-gtm-container-overview__missing-base" role="alert">
        <p>{{ errorMessage }}</p>
        <pre><code>composer require artisanpack-ui/google</code></pre>
    </div>
    <div v-else class="ap-gtm-container-overview">
        <header class="ap-gtm-container-overview__header">
            <h2 class="ap-gtm-container-overview__title">Container overview</h2>
            <button
                type="button"
                class="ap-gtm-container-overview__refresh"
                :disabled="loading"
                @click="load"
            >
                {{ loading ? 'Loading…' : 'Refresh' }}
            </button>
        </header>

        <div v-if="errorMessage" class="ap-gtm-container-overview__error" role="alert">
            {{ errorMessage }}
        </div>
        <p v-else-if="!data" class="ap-gtm-container-overview__empty">No container data yet.</p>
        <template v-else>
            <dl class="ap-gtm-container-overview__meta">
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>Name</dt>
                    <dd>{{ data.container.name }}</dd>
                </div>
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>Public ID</dt>
                    <dd><code>{{ data.container.publicId }}</code></dd>
                </div>
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>Workspace</dt>
                    <dd>{{ data.workspace.name }}</dd>
                </div>
                <div class="ap-gtm-container-overview__meta-item">
                    <dt>Last published version</dt>
                    <dd>{{ versionLabel(data.latestVersion) }}</dd>
                </div>
            </dl>

            <dl class="ap-gtm-container-overview__counts">
                <div class="ap-gtm-container-overview__tile">
                    <dt>Tags</dt>
                    <dd>{{ new Intl.NumberFormat().format(data.counts.tags) }}</dd>
                </div>
                <div class="ap-gtm-container-overview__tile">
                    <dt>Triggers</dt>
                    <dd>{{ new Intl.NumberFormat().format(data.counts.triggers) }}</dd>
                </div>
                <div class="ap-gtm-container-overview__tile">
                    <dt>Variables</dt>
                    <dd>{{ new Intl.NumberFormat().format(data.counts.variables) }}</dd>
                </div>
            </dl>
        </template>
    </div>
</template>
