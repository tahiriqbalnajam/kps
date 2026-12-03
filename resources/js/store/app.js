import Cookies from 'js-cookie'
import {getLanguage} from '@/lang'
import {defineStore} from "pinia"
import defaultSettings from '../settings'

export const appStore = defineStore('app', {
  state: () => {
    return {
      sidebar: {
        opened: Cookies.get('sidebarStatus') ? !!+Cookies.get('sidebarStatus') : true,
        withoutAnimation: false,
      },
      device: 'desktop',
      language: getLanguage(),
      size: Cookies.get('size') || 'medium',
      // Page caching (keep-alive) lives in the tags-view store's cachedViews.
      settings: defaultSettings
    }
  },
  actions: {
    toggleSideBar() {
      this.$patch((state) => {
        state.sidebar.opened = !state.sidebar.opened;
        state.sidebar.withoutAnimation = false;
        if (state.sidebar.opened) {
          Cookies.set('sidebarStatus', 1);
        } else {
          Cookies.set('sidebarStatus', 0);
        }
      })
    },
    openSideBar(data) {
      this.$patch((state) => {
        Cookies.set('sidebarStatus', 1)
        state.sidebar.opened = data
      })
    },
    closeSideBar(withoutAnimation) {
      this.$patch((state) => {
        Cookies.set('sidebarStatus', 0)
        state.sidebar.opened = false
        state.sidebar.withoutAnimation = withoutAnimation;
      })
    },
    toggleDevice(device) {
      this.$patch((state) => {
        state.device = device
      })
    },
    setLanguage(language) {
      this.$patch((state) => {
        state.language = language
        Cookies.set('language', language)
      })
    },
    setSize(size) {
      this.$patch((state) => {
        state.size = size
        Cookies.set('size', size)
      })
    },
    changeSetting(data) {
      this.$patch((state) => {
        state.settings = {...state.settings, ...data}
      })
    }
  }
})
