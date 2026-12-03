<template>
  <div class="app-main" :class="{ 'show-tag-view': settings.showTagsView }">
    <router-view v-slot="{ Component, route: viewRoute }">
      <!--has transition  Judging by settings.mainNeedAnimation-->
      <transition v-if="settings.mainNeedAnimation" name="fade-transform" mode="out-in">
        <keep-alive :include="cachedViews">
          <component :is="cacheable(Component, viewRoute)" />
        </keep-alive>
      </transition>
      <!-- no transition -->
      <keep-alive v-else :include="cachedViews">
        <component :is="cacheable(Component, viewRoute)" />
      </keep-alive>
    </router-view>
  </div>
</template>

<script setup>
import { h, markRaw } from 'vue'
import { appStore } from '@/store/app'
import { tagsViewStore } from '@/store/tags-view'
import getPageTitle from '@/utils/get-page-title'
import i18n from '@/utils/i18n'

const {generateTitle} = i18n()
const route = useRoute()
const useAppStore = appStore()
const useTagsViewStore = tagsViewStore()
const settings = computed(() => {
  return useAppStore.settings
})

// ── Page caching ────────────────────────────────────────────────────────
// A page stays alive (search text, filters, page number, scroll, open
// panels) while its tab is open, unless its route sets meta.noCache. The
// cached route names live in the tags-view store, so closing a tab,
// "Close Others"/"Close All" and the tab's "Refresh" drop the cached copy.
const cachedViews = computed(() => {
  return useTagsViewStore.cachedViews
})

watch(
  () => route.name,
  () => {
    // set page title
    document.title = getPageTitle(generateTitle(route.meta.title))
    // Register the page we are entering. Done here as well as in TagsView so
    // the name is in <keep-alive include> before the page first renders.
    useTagsViewStore.addCachedView(route)
  },
  { immediate: true }
)

// <keep-alive include> matches a *component name*, but cachedViews holds
// *route names* ("Students List") and most pages are <script setup> files
// whose only name is their file name ("StudentList"), so nothing ever
// matched. Each page is therefore wrapped in a tiny component named after
// its route: route name == cache key, with no per-view name to keep in sync.
const wrappers = new Map()
const cacheable = (Component, viewRoute) => {
  const name = viewRoute?.name
  const leaf = viewRoute?.matched?.[viewRoute.matched.length - 1]
  // Only wrap when this router-view is showing the route's own page.
  if (!Component || typeof name !== 'string' || Component.type !== leaf?.components?.default) {
    return Component
  }
  let wrapper = wrappers.get(name)
  if (!wrapper) {
    wrapper = markRaw({
      name,
      props: { page: { type: Object, required: true } },
      // A fresh page vnode arrives on every visit, so router-view's ref and
      // in-page route guards keep pointing at the live instance.
      setup: (props) => () => props.page,
    })
    wrappers.set(name, wrapper)
  }
  return h(wrapper, { page: Component })
}
</script>

<style scoped lang="scss">
.app-main {
  padding: $appMainPadding;
  /*50 = navbar  */
  position: relative;
}
// min-height (not height): short pages fill exactly one viewport below the
// navbar + tags bar, long pages grow with their content — so the page
// background never cuts off mid-scroll.
.show-tag-view {
  min-height: calc(100vh - #{$navBarHeight} - #{$tagViewHeight}) !important;
}
.fixed-header + .app-main {
  padding-top: 50px;
}
</style>

<style lang="scss">
.el-popup-parent--hidden {
  .fixed-header {
    padding-right: 15px;
  }
}
</style>
