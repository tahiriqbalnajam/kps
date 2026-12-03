<template>
  <div class="navbar">
    <div class="navbar-left">
      <span v-if="settings.showHamburger" class="nav-btn" :title="opened ? 'Collapse menu' : 'Expand menu'" @click="toggleSideBar">
        <el-icon><Fold v-if="opened" /><Expand v-else /></el-icon>
      </span>
      <breadcrumb class="breadcrumb-container" />
    </div>

    <!--nav title-->
    <div v-if="settings.showNavbarTitle" class="heardCenterTitle">{{ settings.showNavbarTitle }}</div>

    <div v-if="settings.ShowDropDown" class="right-menu">

      <!-- ── Session Selector ── -->
      <div class="session-selector">
        <el-select
          :model-value="useSessionStore.currentSessionId"
          placeholder="Select session"
          class="session-sel"
          :class="{ past: currentSession && !currentSession.is_active }"
          popper-class="session-pop"
          style="width: 200px"
          :loading="!useSessionStore.loaded"
          @change="handleSessionChange"
        >
          <template #prefix>
            <el-icon class="session-ico"><Calendar /></el-icon>
          </template>
          <template #label="{ label }">
            <span class="session-label">
              <span class="session-name">{{ label }}</span>
              <span v-if="currentSession" class="session-state" :class="currentSession.is_active ? 'on' : 'off'">
                <i></i>{{ currentSession.is_active ? 'Active' : 'Past' }}
              </span>
            </span>
          </template>
          <el-option-group label="Academic sessions">
            <el-option
              v-for="s in useSessionStore.sessions"
              :key="s.id"
              :value="s.id"
              :label="s.name"
            >
              <div class="session-opt">
                <div>
                  <div class="session-opt-name">{{ s.name }}</div>
                  <div v-if="s.start_date" class="session-opt-dates">{{ formatDate(s.start_date) }} – {{ formatDate(s.end_date) }}</div>
                </div>
                <el-tag v-if="s.is_active" type="success" size="small" effect="light" round>Active</el-tag>
                <el-tag v-else type="info" size="small" effect="plain" round>Closed</el-tag>
              </div>
            </el-option>
          </el-option-group>
        </el-select>
      </div>
      <!-- ── end Session Selector ── -->

      <ScreenFull class="nav-btn" />

      <el-tooltip :content="pendingComplaints ? pendingComplaints + ' pending complaints' : 'No pending complaints'" placement="bottom">
        <el-badge
          :value="pendingComplaints"
          :hidden="pendingComplaints === 0"
          :max="99"
          :offset="[-6, 6]"
          class="notification-badge"
        >
          <span class="nav-btn" @click="goToComplaints"><el-icon><Bell /></el-icon></span>
        </el-badge>
      </el-tooltip>

      <el-dropdown trigger="click">
        <div class="user-box">
          <el-avatar :size="34" :src="useUserStore.avatar || undefined" class="user-avatar">{{ initials }}</el-avatar>
          <div class="user-text">
            <div class="user-name">{{ useUserStore.name || 'User' }}</div>
            <div class="user-role">{{ roleLabel }}</div>
          </div>
          <el-icon class="user-caret"><ArrowDown /></el-icon>
        </div>
        <template #dropdown>
          <el-dropdown-menu>
            <router-link to="/profile/edit">
              <el-dropdown-item :icon="User">My profile</el-dropdown-item>
            </router-link>
            <router-link to="/">
              <el-dropdown-item :icon="HomeFilled">Dashboard</el-dropdown-item>
            </router-link>
            <el-dropdown-item divided :icon="SwitchButton" @click="loginOut">Log out</el-dropdown-item>
          </el-dropdown-menu>
        </template>
      </el-dropdown>
    </div>
  </div>
</template>

<script setup>
import ScreenFull from '@/components/ScreenFull/index.vue'
import ComplaintResource from '@/api/complaint'
import { Bell, Calendar, Fold, Expand, ArrowDown, User, HomeFilled, SwitchButton } from '@element-plus/icons-vue'
import Breadcrumb from './Breadcrumb'
import { appStore } from '@/store/app'
import { userStore } from '@/store/user'
import { sessionStore } from '@/store/session'
import { ElMessage } from 'element-plus'

const router = useRouter()
const useUserStore = userStore()
const useAppStore  = appStore()
const useSessionStore = sessionStore()

const settings = computed(() => useAppStore.settings)
const opened   = computed(() => useAppStore.sidebar.opened)

const toggleSideBar = () => useAppStore.toggleSideBar()

const currentSession = computed(() => useSessionStore.currentSession)
const initials = computed(() => (useUserStore.name || 'U').split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase())
const roleLabel = computed(() => {
  const r = Object.values(useUserStore.roles || {})[0] || ''
  return r ? r.charAt(0).toUpperCase() + r.slice(1) : ''
})
const formatDate = (d) => {
  if (!d) return ''
  const dt = new Date(d)
  return isNaN(dt) ? d : dt.toLocaleDateString('en-GB', { month: 'short', year: 'numeric' })
}

// ── Complaint notification badge ──
const complaintResource = new ComplaintResource()
const pendingComplaints = ref(0)
let complaintsTimer = null

const fetchPendingComplaints = async () => {
  try {
    const response = await complaintResource.list({ status: 'pending', limit: 1 })
    pendingComplaints.value = response?.complaints?.total ?? response?.data?.complaints?.total ?? 0
  } catch (e) {
    console.warn('Failed to fetch pending complaints count:', e)
  }
}

const goToComplaints = () => router.push('/communication/complaints')

// Initialise session list when the navbar mounts (once per session)
onMounted(() => {
  useSessionStore.init()
  fetchPendingComplaints()
  // Refresh the badge periodically so new complaints show up
  complaintsTimer = setInterval(fetchPendingComplaints, 60000)
})

onUnmounted(() => {
  if (complaintsTimer) clearInterval(complaintsTimer)
})

const handleSessionChange = (id) => {
  useSessionStore.setSession(id)
  const name = useSessionStore.currentSession?.name ?? ''
  ElMessage({ message: `Switched to session: ${name}`, type: 'success', duration: 1800 })
}

const loginOut = async () => {
  await useUserStore.logout().then(() => {
    useSessionStore.clear()
    router.push(`/login?redirect=/`)
  })
}
</script>

<style lang="scss" scoped>
.navbar {
  height: $navBarHeight;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 0 20px 0 12px;
  background: var(--el-bg-color);
  border-bottom: 1px solid var(--el-border-color-lighter);
}

.navbar-left {
  display: flex;
  align-items: center;
  min-width: 0;
}

.nav-btn {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  display: inline-grid;
  place-items: center;
  font-size: 18px;
  color: var(--el-text-color-regular);
  cursor: pointer;
  transition: background .2s, color .2s;

  &:hover {
    background: var(--el-fill-color-light);
    color: var(--el-color-primary);
  }
}

.right-menu {
  display: flex;
  align-items: center;
  gap: 6px;
}

// ── Session picker: green pill when active, orange when viewing a past session
.session-selector {
  margin-right: 8px;

  :deep(.session-sel .el-select__wrapper) {
    border-radius: 999px;
    padding: 4px 12px;
    background: color-mix(in srgb, var(--c-green) 9%, var(--el-bg-color));
    box-shadow: 0 0 0 1px color-mix(in srgb, var(--c-green) 35%, transparent) inset;
    transition: box-shadow .2s, background .2s;

    &:hover {
      box-shadow: 0 0 0 1px var(--c-green) inset;
    }
  }

  :deep(.session-sel.past .el-select__wrapper) {
    background: color-mix(in srgb, var(--c-amber) 10%, var(--el-bg-color));
    box-shadow: 0 0 0 1px color-mix(in srgb, var(--c-amber) 45%, transparent) inset;
  }

  .session-ico {
    color: var(--c-green);
    font-size: 16px;
  }

  .past .session-ico {
    color: var(--c-amber);
  }
}

.session-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.session-name {
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.session-state {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  font-weight: 500;

  i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
  }

  &.on {
    color: var(--c-green);

    i {
      animation: session-pulse 2s infinite;
    }
  }

  &.off {
    color: var(--c-amber);
  }
}

@keyframes session-pulse {
  0% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--c-green) 55%, transparent); }
  70% { box-shadow: 0 0 0 6px transparent; }
  100% { box-shadow: 0 0 0 0 transparent; }
}

.notification-badge {
  :deep(.el-badge__content) {
    border: 2px solid var(--el-bg-color);
  }
}

.user-box {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 4px 8px 4px 4px;
  margin-left: 6px;
  border-radius: 10px;
  cursor: pointer;
  transition: background .2s;

  &:hover {
    background: var(--el-fill-color-light);
  }

  .user-avatar {
    background: linear-gradient(135deg, var(--c-violet), var(--c-pink));
    color: #fff;
    font-weight: 600;
    font-size: 13px;
  }

  .user-name {
    font-size: 13.5px;
    font-weight: 600;
    line-height: 1.25;
    color: var(--el-text-color-primary);
  }

  .user-role {
    font-size: 12px;
    line-height: 1.25;
    color: var(--el-text-color-secondary);
  }

  .user-caret {
    color: var(--el-text-color-secondary);
  }
}

.heardCenterTitle {
  text-align: center;
  position: absolute;
  top: 50%;
  left: 46%;
  font-weight: 600;
  font-size: 18px;
  transform: translate(-50%, -50%);
}

@media (max-width: 768px) {
  .user-text,
  .user-caret,
  .breadcrumb-container {
    display: none;
  }

  .session-selector :deep(.session-sel) {
    width: 150px !important;
  }
}
</style>

<style lang="scss">
// Session dropdown (teleported, so not scoped)
.session-pop {
  .el-select-dropdown__item {
    height: auto;
    line-height: 1.3;
    padding: 8px 16px;
  }

  .session-opt {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-width: 210px;
  }

  .session-opt-name {
    font-weight: 600;
  }

  .session-opt-dates {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    font-weight: 400;
  }
}
</style>
