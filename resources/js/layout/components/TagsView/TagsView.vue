<template>
  <div id="tags-view-container" class="tags-view-container">
    <div class="tags-view-wrapper">
      <router-link
        v-for="tag in visitedViews"
        ref="refTag"
        :key="tag.path"
        :class="isActive(tag) ? 'active' : ''"
        :to="{ path: tag.path, query: tag.query, fullPath: tag.fullPath }"
        tag="span"
        class="tags-view-item"
        @click.middle="!isAffix(tag) ? closeSelectedTag(tag) : ''"
        @contextmenu.prevent="openMenu(tag, $event)"
      >
        {{ generateTitle(tag.title) }}
        <Close v-if="!isAffix(tag)" class="el-icon-close" @click.prevent.stop="closeSelectedTag(tag)"></Close>
      </router-link>
    </div>
    <ul v-show="visible" :style="{ left: left + 'px', top: top + 'px' }" class="contextmenu">
      <li @click="refreshSelectedTag(selectedTag)">Refresh</li>
      <li v-if="!isAffix(selectedTag)" @click="closeSelectedTag(selectedTag)">Close</li>
      <li @click="closeOthersTags">Close Others</li>
      <li @click="closeAllTags(selectedTag)">Close All</li>
    </ul>
  </div>
</template>

<script setup>
// import ScrollPane from './ScrollPane'
import path from 'path'
import { Close } from '@element-plus/icons-vue'
import { tagsViewStore } from '@/store/tags-view'
import { permissionStore } from '@/store/permission'
import i18n from "@/utils/i18n"

const $route = useRoute()
const $router = useRouter()

const {generateTitle} = i18n()
const usePermissionStore = permissionStore()
const useTagsViewStore = tagsViewStore()

const resData = reactive({
  visible: false,
  top: 0,
  left: 0,
  selectedTag: {},
  affixTags: []
})

const visitedViews = computed(() => {
  return useTagsViewStore.visitedViews
})
const routes = computed(() => {
  return usePermissionStore.routes
})
watch(
  () => $route.path,
  () => {
    addTags()
    // Keep the active tab visible when the bar overflows (horizontal scroll)
    nextTick(() => {
      document.querySelector('.tags-view-item.active')?.scrollIntoView({ behavior: 'smooth', inline: 'nearest' })
    })
  }
)
watch(
  () => resData.visible,
  (value) => {
    if (value) {
      document.body.addEventListener('click', closeMenu)
    } else {
      document.body.removeEventListener('click', closeMenu)
    }
  }
)

watch(
  () => resData.visible,
  (value) => {
    if (value) {
      document.body.addEventListener('click', closeMenu)
    } else {
      document.body.removeEventListener('click', closeMenu)
    }
  }
)

onMounted(() => {
  initTags()
  addTags()
})

const isActive = (route) => {
  return route.path === $route.path
}
const isAffix = (tag) => {
  return tag.meta && tag.meta.affix
}

const filterAffixTags = (routes, basePath = '/') => {
  let tags = []
  routes.forEach((route) => {
    if (route.meta && route.meta.affix) {
      const tagPath = path.resolve(basePath, route.path)
      tags.push({
        fullPath: tagPath,
        path: tagPath,
        name: route.name,
        meta: { ...route.meta }
      })
    }
    if (route.children) {
      const tempTags = filterAffixTags(route.children, route.path)
      if (tempTags.length >= 1) {
        tags = [...tags, ...tempTags]
      }
    }
  })
  return tags
}
const initTags = () => {
  const affixTags = (resData.affixTags = filterAffixTags(routes.value))
  for (const tag of affixTags) {
    // Must have tag name
    if (tag.name) {
      useTagsViewStore.addVisitedView(tag)
    }
  }
}

const addTags = () => {
  const { name } = $route
  if (name) {
    useTagsViewStore.addView($route)
  }
  return false
}
// Drop the page's kept-alive copy, then bounce through /redirect so it
// remounts with fresh data. (Path and query go separately: vue-router 4
// ignores a "?query" written inside `path`.)
const refreshSelectedTag = (view) => {
  useTagsViewStore.delCachedView(view).then(() => {
    nextTick(() => {
      $router.replace({ path: '/redirect' + view.path, query: view.query })
    })
  })
}
// delView also drops the tab's cached page, so reopening it starts fresh.
const closeSelectedTag = (view) => {
  useTagsViewStore.delView(view).then(({ visitedViews }) => {
    if (isActive(view)) {
      toLastView(visitedViews, view)
    }
  })
}
const closeOthersTags = () => {
  $router.push(resData.selectedTag)
  useTagsViewStore.delOthersViews(resData.selectedTag)
}
const closeAllTags = (view) => {
  useTagsViewStore.delAllViews().then(({ visitedViews }) => {
    if (resData.affixTags.some((tag) => tag.path === view.path)) {
      return
    }
    toLastView(visitedViews, view)
  })
}
const toLastView = (visitedViews, view) => {
  const latestView = visitedViews.slice(-1)[0]
  if (latestView) {
    $router.push(latestView.fullPath)
  } else {
    // now the default is to redirect to the home page if there is no tags-view,
    // you can adjust it according to your needs.
    if (view.name === 'Dashboard') {
      // to reload home page
      $router.replace({ path: '/redirect' + view.path, query: view.query })
    } else {
      $router.push('/')
    }
  }
}

const { proxy } = getCurrentInstance()
const openMenu = (tag, e) => {
  const menuMinWidth = 105
  const offsetLeft = proxy.$el.getBoundingClientRect().left // container margin left
  const offsetWidth = proxy.$el.offsetWidth // container width
  const maxLeft = offsetWidth - menuMinWidth // left boundary
  const left = e.clientX - offsetLeft + 15 // 15: margin right

  if (left > maxLeft) {
    resData.left = maxLeft
  } else {
    resData.left = left
  }
  resData.top = e.clientY
  resData.visible = true
  resData.selectedTag = tag
}
const closeMenu = () => {
  resData.visible = false
}

//export to page use
const { visible, top, left, selectedTag } = toRefs(resData)
</script>

<style lang="scss" scoped>
.tags-view-container {
  height: $tagViewHeight;
  width: 100%;
  background: var(--el-bg-color);
  border-bottom: 1px solid var(--el-border-color-lighter);
  overflow: hidden;
  .tags-view-wrapper {
    height: $tagViewHeight;
    white-space: nowrap;
    overflow-x: auto;
    overflow-y: hidden;
    scrollbar-width: thin;
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 0 16px;

    &::-webkit-scrollbar {
      height: 4px;
    }
    &::-webkit-scrollbar-thumb {
      background: #c0c4cc;
      border-radius: 2px;
    }
    &::-webkit-scrollbar-track {
      background: transparent;
    }

    .tags-view-item {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      position: relative;
      cursor: pointer;
      height: 28px;
      line-height: 28px;
      border: 1px solid var(--el-border-color-lighter);
      border-radius: 999px;
      color: var(--el-text-color-regular);
      background: var(--el-fill-color-lighter);
      padding: 0 12px;
      font-size: 12.5px;
      flex: none;
      transition: background .2s, color .2s, border-color .2s;
      &:hover {
        color: var(--el-color-primary);
        border-color: var(--el-color-primary-light-7);
      }
      &.active {
        background-color: var(--el-color-primary-light-9);
        color: var(--el-color-primary);
        border-color: var(--el-color-primary-light-7);
        font-weight: 600;
        &::before {
          content: '';
          background: var(--el-color-primary);
          display: inline-block;
          width: 6px;
          height: 6px;
          border-radius: 50%;
          margin-right: 2px;
        }
      }
    }
  }
  .contextmenu {
    margin: 0;
    background: #fff;
    z-index: 3000;
    position: absolute;
    list-style-type: none;
    padding: 5px 0;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 400;
    color: #333;
    box-shadow: 2px 2px 3px 0 rgba(0, 0, 0, 0.3);
    li {
      margin: 0;
      padding: 7px 16px;
      cursor: pointer;
      &:hover {
        background: #eee;
      }
    }
  }
}
</style>

<style lang="scss">
//reset element css of el-icon-close
.tags-view-wrapper {
  .tags-view-item {
    border-radius: 3px;
    .el-icon-close {
      border-radius: 6px;
      width: 12px;
      height: 12px;
      transition: all 0.3s cubic-bezier(0.645, 0.045, 0.355, 1);
      transform-origin: 100% 50%;
      vertical-align: -2px;
      &:hover {
        background-color: #b4bccc;
        color: #fff;
      }
    }
  }
}
</style>
