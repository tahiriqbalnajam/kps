<template>
  <div />
</template>

<script setup>
// Bounce straight back to the page being refreshed. TagsView's "Refresh"
// removes that page from the keep-alive cache and routes here first, so
// returning to it mounts a fresh copy (new data, cleared state).
const route = useRoute()
const router = useRouter()

router.replace({ path: '/' + route.params.path, query: route.query })
</script>
