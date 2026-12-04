<template>
  <div class="login-page">
    <div class="login-shell">
      <!-- Brand side -->
      <aside class="login-brand">
        <div class="brand-top">
          <img v-if="schoolLogo" :src="schoolLogo" alt="" class="brand-logo">
          <span v-else class="brand-mark">{{ (schoolName || 'S').charAt(0) }}</span>
        </div>
        <div class="brand-body">
          <h1 class="brand-name">{{ schoolName }}</h1>
          <p class="brand-line">Attendance, fee, exams and parents, in one place.</p>
        </div>
        <div class="register" aria-hidden="true">
          <span v-for="(d, i) in register" :key="i" :class="'dot dot-' + d"/>
        </div>
      </aside>

      <!-- Form side -->
      <main class="login-main">
        <div class="login-lang">
          <lang-select/>
        </div>

        <div class="login-mobile-brand">
          <img v-if="schoolLogo" :src="schoolLogo" alt="" class="brand-logo">
          <span v-else class="brand-mark">{{ (schoolName || 'S').charAt(0) }}</span>
          <span class="mobile-name">{{ schoolName }}</span>
        </div>

        <h2 class="login-title">{{ $t('login.title') }}</h2>
        <p class="login-sub">Use the email or phone number your school registered.</p>

        <el-form
            ref="ruleFormRef"
            :model="loginForm"
            :rules="loginRules"
            class="login-form"
            label-position="top"
            size="large"
            @submit.prevent="handleLogin(ruleFormRef)"
        >
          <el-form-item label="Email or phone" prop="email">
            <el-input
                v-model="loginForm.email"
                name="email"
                autocomplete="username"
                placeholder="you@school.pk or 03xx xxxxxxx"
                prefix-icon="User"
            />
          </el-form-item>
          <el-form-item :label="$t('login.password')" prop="password">
            <el-input
                v-model="loginForm.password"
                name="password"
                type="password"
                autocomplete="current-password"
                placeholder="Your password"
                prefix-icon="Lock"
                show-password
            />
          </el-form-item>
          <el-button
              :loading="loading"
              type="primary"
              native-type="submit"
              class="login-btn"
          >
            {{ $t('login.logIn') }}
          </el-button>
        </el-form>

        <p class="login-foot">Powered by IDLBridge</p>
      </main>
    </div>
  </div>
</template>

<script>
import LangSelect from '@/components/LangSelect/index.vue'
import {validEmail} from '@/utils/validate'
import {csrf} from '@/api/auth'
import {onMounted, reactive, toRefs, watch} from "vue"
import {useRoute, useRouter} from "vue-router"
import {userStore} from "@/store/user"
import { ElMessage } from 'element-plus'
import request from '@/utils/request'
import setting from '@/settings'
import {useI18n} from "vue-i18n";

export default {
  name: 'Login',
  components: {LangSelect},
  setup(props, ctx) {
    const router = useRouter()
    const validateEmail = (rule, value, callback) => {
      if (!value || value.trim().length === 0) {
        callback(new Error('Please enter your email or phone number'))
      } else {
        callback()
      }
    }
    const validatePass = (rule, value, callback) => {
      if (value.length < 4) {
        callback(new Error('Password must be at least 4 characters'))
      } else {
        callback()
      }
    }
    const resData = reactive({
      loginForm: {
        email: '',
        password: '',
      },
      ruleFormRef: {},
      loginRules: {
        email: [{required: true, trigger: 'blur', validator: validateEmail}],
        password: [{required: true, trigger: 'blur', validator: validatePass}],
      },
      loading: false,
      redirect: undefined,
      otherQuery: {},
      schoolName: setting.title,
      schoolLogo: '',
    })

    // Each school (subdomain) shows its own name and logo, from its settings.
    onMounted(async () => {
      try {
        const {data} = await request({url: '/settings/public', method: 'get'})
        const s = data.settings || {}
        if (s.school_name) resData.schoolName = s.school_name
        if (s.school_logo) resData.schoolLogo = '/' + s.school_logo
      } catch {
        // keep the defaults
      }
    })
    const useUserStore = userStore()
    const {t} = useI18n()
    const handleLogin = (formEl) => {
      if (!formEl) {
        return
      }
      formEl.validate((valid) => {
        if (valid) {
          resData.loading = true
          csrf().then(() => {
            useUserStore.login(resData.loginForm).then(() => {
              ElMessage({ message: t('login.loginSuccess'), type: 'success' })
              router.push({path: resData.redirect || '/', query: resData.otherQuery}, onAbort => {
              })
              resData.loading = false
            }).catch(() => {
              resData.loading = false
            })
          })
        } else {
          console.log('error submit!!')
          return false
        }
      })
    }
    const getOtherQuery = (query) => {
      return Object.keys(query).reduce((acc, cur) => {
        if (cur !== 'redirect') {
          acc[cur] = query[cur]
        }
        return acc
      }, {})
    }

    const route = useRoute()
    watch(() => route.query, (query) => {
      if (query) {
        resData.redirect = query.redirect
        resData.otherQuery = getOtherQuery(query)
      }
    }, {immediate: true})
    // Decorative attendance register: 6 weeks x 6 days, a few absences.
    const register = Array.from({length: 36}, (_, i) =>
      [7, 16, 23, 31].includes(i) ? 'a' : (i === 12 ? 'l' : 'p'))

    return {
      ...toRefs(resData),
      register,
      handleLogin,
      getOtherQuery,
    }
  }
}
</script>

<style lang="scss" scoped>
.login-page {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 24px 16px;
  box-sizing: border-box;
  background: var(--page-bg, #f5f7fa);
}

.login-shell {
  width: 100%;
  max-width: 920px;
  min-height: 540px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 1px 2px rgba(16, 24, 40, .04), 0 12px 32px rgba(16, 24, 40, .06);
}

// ── Brand side ──────────────────────────────────────────────
.login-brand {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 28px;
  padding: 40px;
  color: #fff;
  background: var(--el-color-primary);
}

.brand-logo {
  width: 52px;
  height: 52px;
  object-fit: contain;
  border-radius: 12px;
  background: #fff;
  padding: 6px;
  box-sizing: border-box;
}

.brand-mark {
  width: 52px;
  height: 52px;
  display: inline-grid;
  place-items: center;
  border-radius: 12px;
  background: rgba(255, 255, 255, .16);
  font-size: 24px;
  font-weight: 700;
}

.brand-name {
  margin: 0;
  font-size: 30px;
  line-height: 1.15;
  font-weight: 700;
  letter-spacing: -.01em;
  max-width: 14ch;
}

.brand-line {
  margin: 12px 0 0;
  font-size: 15px;
  line-height: 1.5;
  color: rgba(255, 255, 255, .78);
  max-width: 30ch;
}

// A small attendance register: present, absent and leave marks.
.register {
  margin-top: auto;
  display: grid;
  grid-template-columns: repeat(6, 14px);
  gap: 10px;

  .dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
  }

  .dot-p { background: rgba(255, 255, 255, .9); }
  .dot-a { background: transparent; box-shadow: inset 0 0 0 2px rgba(255, 255, 255, .45); }
  .dot-l { background: var(--c-amber, #f59e0b); }
}

// ── Form side ───────────────────────────────────────────────
.login-main {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 48px 48px 32px;
}

.login-lang {
  position: absolute;
  top: 16px;
  right: 12px;
  color: var(--el-text-color-secondary);
}

.login-mobile-brand {
  display: none;
}

.login-title {
  margin: 0;
  font-size: 22px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.login-sub {
  margin: 6px 0 28px;
  font-size: 14px;
  color: var(--el-text-color-secondary);
}

.login-form {
  :deep(.el-form-item__label) {
    font-weight: 500;
    color: var(--el-text-color-regular);
  }
}

.login-btn {
  width: 100%;
  margin-top: 8px;
  height: 44px;
  font-size: 15px;
}

.login-foot {
  margin: 32px 0 0;
  font-size: 12px;
  color: var(--el-text-color-placeholder);
  text-align: center;
}

// ── Phone ───────────────────────────────────────────────────
@media (max-width: 760px) {
  .login-page {
    place-items: start center;
  }

  .login-shell {
    grid-template-columns: 1fr;
    min-height: 0;
  }

  .login-brand {
    display: none;
  }

  .login-main {
    padding: 28px 20px 20px;
  }

  .login-mobile-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;

    .brand-logo {
      width: 40px;
      height: 40px;
      background: var(--el-fill-color-light);
    }

    .brand-mark {
      width: 40px;
      height: 40px;
      font-size: 18px;
      color: #fff;
      background: var(--el-color-primary);
    }

    .mobile-name {
      font-weight: 600;
      font-size: 16px;
      color: var(--el-text-color-primary);
    }
  }
}
</style>
