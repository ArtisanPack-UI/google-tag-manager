<script setup lang="ts">
import { onMounted } from 'vue'
import { installGtmSnippet } from '../shared/snippet'

const props = defineProps<{
    containerId: string
    dataLayerName?: string
}>()

onMounted(() => {
    installGtmSnippet({
        containerId: props.containerId,
        dataLayerName: props.dataLayerName,
    })
})
</script>

<template>
    <!-- The snippet is injected imperatively into <head>; nothing to render. -->
</template>
