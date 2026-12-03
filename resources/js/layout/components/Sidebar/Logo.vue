<template>
  <div class="sidebar-logo-container" :class="{ collapse: collapse }">
    <router-link class="sidebar-logo-link" to="/">
      <img v-if="logo && logo !== favicon" :src="logo" class="sidebar-logo" />
      <span v-else class="sidebar-logo-mark">{{ (title || 'S').charAt(0) }}</span>
      <h1 v-if="!collapse" class="sidebar-title">{{ title }}</h1>
    </router-link>
  </div>
</template>

<script setup>
import { reactive, toRefs, onMounted } from 'vue'
import setting from '@/settings'
import favicon from '@/assets/login/favicon.ico'
import Resource from '@/api/resource'

defineProps({
  collapse: {
    type: Boolean,
    required: true
  }
})

const resData = reactive({
  title: setting.title,
  logo: favicon
})

const { title, logo } = toRefs(resData)

const settingsResource = new Resource('settings')

onMounted(async () => {
  try {
    const { data } = await settingsResource.list()
    const settings = data.settings
    if (settings.school_name) {
      resData.title = settings.school_name
    }
    if (settings.school_logo) {
      resData.logo = '/' + settings.school_logo
    }
  } catch {
    // Fall back to defaults
  }
})
</script>

<style lang="scss">
.sidebar-logo-container {
  position: relative;
  width: 100%;
  height: $navBarHeight;
  border-bottom: 1px solid var(--el-border-color-lighter);
  overflow: hidden;

  .sidebar-logo-link {
    height: 100%;
    display: flex !important;
    align-items: center;
    gap: 10px;
    padding: 0 18px;
  }

  .sidebar-logo {
    width: 32px;
    height: 32px;
    object-fit: contain;
    border-radius: 8px;
    flex: none;
  }

  .sidebar-logo-mark {
    width: 32px;
    height: 32px;
    border-radius: 9px;
    background: var(--brand-gradient);
    color: #fff;
    display: grid;
    place-items: center;
    font-weight: 700;
    font-size: 15px;
    flex: none;
    line-height: 1;
  }

  .sidebar-title {
    margin: 0;
    color: var(--el-text-color-primary);
    font-weight: 600;
    font-size: 15px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  &.collapse .sidebar-logo-link {
    justify-content: center;
    padding: 0;
  }
}
</style>
