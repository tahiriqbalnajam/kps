import {defineStore} from "pinia";

export const tagsViewStore = defineStore('tagsView', {
  state: () => {
    return {
      visitedViews: [],
      cachedViews: []
    }
  },
  actions: {
    addView(view) {
      this.addVisitedView(view)
      this.addCachedView(view)
    },
    addVisitedView(view) {
      this.$patch((state) => {
        if (state.visitedViews.some(v => v.path === view.path)) {
          return;
        }

        state.visitedViews.push(
          Object.assign(
            {},
            view,
            {
              title: view.meta.title || 'no-name',
            }
          )
        );

        // Cap the tab bar: drop the oldest non-affix tab(s) beyond the limit
        // so the bar never overflows into multiple lines. Affix tabs (e.g.
        // Dashboard) are pinned and never removed.
        const MAX_TABS = 12;
        while (state.visitedViews.length > MAX_TABS) {
          const idx = state.visitedViews.findIndex(v => !v.meta?.affix)
          if (idx === -1) break
          const [dropped] = state.visitedViews.splice(idx, 1)
          if (dropped?.name) {
            const ci = state.cachedViews.indexOf(dropped.name)
            if (ci !== -1) state.cachedViews.splice(ci, 1)
          }
        }
      })
    },
    // cachedViews is the <keep-alive include> list in AppMain: route names of
    // the pages kept alive. Routes with meta.noCache always load fresh.
    addCachedView(view) {
      this.$patch((state) => {
        if (!view.name || view.meta?.noCache || state.cachedViews.includes(view.name)) {
          return;
        }
        state.cachedViews.push(view.name);
      })
    },

    delView(view) {
      return new Promise(resolve => {
        this.delVisitedView(view)
        this.delCachedView(view)
        this.$patch((state) => {
          resolve({
            visitedViews: [...state.visitedViews],
            cachedViews: [...state.cachedViews],
          })
        })
      });
    },
    delVisitedView(view) {
      return new Promise(resolve => {
        this.$patch((state) => {
          for (const [i, v] of state.visitedViews.entries()) {
            if (v.path === view.path) {
              state.visitedViews.splice(i, 1)
              break
            }
          }
          resolve([...state.visitedViews])
        })
      });
    },
    delCachedView(view) {
      return new Promise(resolve => {
        this.$patch((state) => {
          for (const i of state.cachedViews) {
            if (i === view.name) {
              const index = state.cachedViews.indexOf(i);
              state.cachedViews.splice(index, 1);
              break;
            }
          }
          resolve([...state.cachedViews])
        })
      })
    },
    delOthersViews(view) {
      return new Promise(resolve => {
        this.delOthersVisitedViews(view)
        this.delOthersCachedViews(view)
        this.$patch((state) => {
          resolve({
            visitedViews: [...state.visitedViews],
            cachedViews: [...state.cachedViews],
          })
        })
      })
    },
    delOthersVisitedViews(view) {
      return new Promise(resolve => {
        this.$patch((state) => {
          state.visitedViews = state.visitedViews.filter(v => {
            return v.meta.affix || v.path === view.path
          })
          resolve([...state.visitedViews])
        })
      })
    },
    delOthersCachedViews(view) {
      return new Promise(resolve => {
        this.$patch((state) => {
          // Keep only the kept tab's page (if it is cached at all); the old
          // loop left every other page cached when the kept one wasn't.
          state.cachedViews = state.cachedViews.filter(name => name === view.name)
          resolve([...state.cachedViews])
        })
      });
    },
    delAllViews(view) {
      return new Promise(resolve => {
        this.delAllVisitedViews()
        this.delAllCachedViews()
        this.$patch((state) => {
          resolve({
            visitedViews: [...state.visitedViews],
            cachedViews: [...state.cachedViews],
          })
        })
      })
    },
    delAllVisitedViews() {
      return new Promise(resolve => {
        this.$patch((state) => {
          // keep affix tags
          state.visitedViews = state.visitedViews.filter(tag => tag.meta.affix)
          resolve([...state.visitedViews])
        })
      });
    },
    delAllCachedViews() {
      return new Promise(resolve => {
        this.$patch((state) => {
          state.cachedViews = []
          resolve([...state.cachedViews])
        })
      });
    },
    updateVisitedView(view) {
      this.$patch((state) => {
        for (let v of state.visitedViews) {
          if (v.path === view.path) {
            v = Object.assign(v, view)
            break
          }
        }
      })
    },
  }
})
