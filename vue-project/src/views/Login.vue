<template>
  <div class="login-page">
    <div class="login-container">
      <div class="login-header">
        <h1>PHP笔记系统</h1>
        <p>安全、便捷的云笔记管理</p>
      </div>
      <div class="login-form">
        <div class="tabs" v-if="!need2fa">
          <button :class="{ active: tab === 'login' }" @click="switchTab('login')">登录</button>
          <button :class="{ active: tab === 'register' }" @click="switchTab('register')">注册</button>
        </div>

        <!-- 两步验证 -->
        <form @submit.prevent="handle2fa" v-if="need2fa">
          <p class="twofa-tip">该账号已启用两步验证，请输入身份验证器中的 6 位验证码（或备用码）</p>
          <div class="form-group">
            <label>验证码</label>
            <input v-model="totpCode" class="input" placeholder="6 位验证码或备用码" maxlength="32" required>
          </div>
          <button type="submit" class="btn btn-primary btn-block" :disabled="loading">{{ loading ? '验证中...' : '验证并登录' }}</button>
          <button type="button" class="btn-link" @click="cancel2fa">返回账号登录</button>
          <div class="error" v-if="error">{{ error }}</div>
        </form>

        <form @submit.prevent="handleLogin" v-if="!need2fa && tab === 'login'">
          <div class="form-group"><label>用户名</label><input v-model="form.username" class="input" placeholder="请输入用户名" required></div>
          <div class="form-group"><label>密码</label><input v-model="form.password" type="password" class="input" placeholder="请输入密码" required></div>
          <div class="form-group" v-if="captchaEnabled">
            <label>验证码</label>
            <div class="captcha-box">
              <input v-model="form.captcha" class="input" placeholder="请输入验证码" maxlength="4" required>
              <img :src="captchaImg" alt="验证码" title="点击刷新" @click="refreshCaptcha">
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block" :disabled="loading">{{ loading ? '登录中...' : '登录' }}</button>
          <div class="error" v-if="error">{{ error }}</div>
        </form>

        <form @submit.prevent="handleRegister" v-if="!need2fa && tab === 'register'">
          <div class="form-group"><label>用户名</label><input v-model="reg.username" class="input" placeholder="3-20位字母数字下划线" required></div>
          <div class="form-group"><label>邮箱</label><input v-model="reg.email" type="email" class="input" placeholder="请输入邮箱" required></div>
          <div class="form-group"><label>密码</label><input v-model="reg.password" type="password" class="input" placeholder="至少8位，含大小写字母、数字和特殊字符" required></div>
          <div class="form-group"><label>确认密码</label><input v-model="reg.confirm" type="password" class="input" placeholder="请再次输入密码" required></div>
          <div class="form-group"><label>邀请码</label><input v-model="reg.invitation_code" class="input" placeholder="如有邀请码请填写"></div>
          <div class="form-group" v-if="captchaEnabled">
            <label>验证码</label>
            <div class="captcha-box">
              <input v-model="reg.captcha" class="input" placeholder="请输入验证码" maxlength="4" required>
              <img :src="captchaImg" alt="验证码" title="点击刷新" @click="refreshCaptcha">
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block" :disabled="loading">{{ loading ? '注册中...' : '注册' }}</button>
          <div class="error" v-if="error">{{ error }}</div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '@/stores/user'
import { authApi } from '@/api'

const router = useRouter()
const userStore = useUserStore()
const tab = ref('login')
const loading = ref(false)
const error = ref('')
const need2fa = ref(false)
const totpCode = ref('')
const captchaEnabled = ref(true)
const captchaImg = ref('Captcha.php')
const form = ref({ username: '', password: '', captcha: '' })
const reg = ref({ username: '', email: '', password: '', confirm: '', invitation_code: '', captcha: '' })

function refreshCaptcha() {
  captchaImg.value = 'Captcha.php?_=' + Date.now()
}

function switchTab(t) {
  tab.value = t
  error.value = ''
  refreshCaptcha()
}

onMounted(async () => {
  try {
    const r = await authApi.getRegistrationMode()
    if (r.success && typeof r.captcha_enabled === 'boolean') {
      captchaEnabled.value = r.captcha_enabled
    }
  } catch (e) { /* 默认启用验证码 */ }
  if (captchaEnabled.value) refreshCaptcha()
})

async function handleLogin() {
  loading.value = true; error.value = ''
  const payload = { username: form.value.username, password: form.value.password }
  if (captchaEnabled.value) payload.captcha = form.value.captcha
  const r = await userStore.login(payload)
  loading.value = false
  if (r.success && r.requires_2fa) {
    need2fa.value = true
    totpCode.value = ''
    return
  }
  if (r.success) {
    router.push('/')
  } else {
    error.value = r.message || '登录失败'
    form.value.captcha = ''
    refreshCaptcha()
  }
}

async function handle2fa() {
  loading.value = true; error.value = ''
  const r = await userStore.login2fa(totpCode.value.trim())
  loading.value = false
  if (r.success) {
    router.push('/')
  } else {
    error.value = r.message || '验证码不正确'
  }
}

function cancel2fa() {
  need2fa.value = false
  totpCode.value = ''
  error.value = ''
  form.value.password = ''
  if (captchaEnabled.value) {
    form.value.captcha = ''
    refreshCaptcha()
  }
}

async function handleRegister() {
  if (reg.value.password !== reg.value.confirm) { error.value = '两次密码不一致'; return }
  loading.value = true; error.value = ''
  const payload = {
    username: reg.value.username,
    email: reg.value.email,
    password: reg.value.password,
    invitation_code: reg.value.invitation_code || null
  }
  if (captchaEnabled.value) payload.captcha = reg.value.captcha
  const r = await authApi.register(payload)
  loading.value = false
  if (r.success) {
    form.value.username = reg.value.username
    reg.value = { username: '', email: '', password: '', confirm: '', invitation_code: '', captcha: '' }
    tab.value = 'login'
    error.value = ''
    refreshCaptcha()
    alert('注册成功，请登录')
  } else {
    error.value = r.message || '注册失败'
    reg.value.captcha = ''
    refreshCaptcha()
  }
}
</script>

<style scoped>
.login-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--primary-bg), var(--secondary-bg)); padding: 20px; }
.login-container { width: 100%; max-width: 400px; }
.login-header { text-align: center; margin-bottom: 30px; }
.login-header h1 { font-size: 28px; font-weight: 600; background: linear-gradient(135deg, var(--accent-gold), var(--accent-copper)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
.login-header p { color: var(--text-secondary); font-size: 14px; }
.login-form { background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 30px; }
.tabs { display: flex; margin-bottom: 24px; }
.tabs button { flex: 1; padding: 12px; background: transparent; border: none; border-bottom: 2px solid transparent; color: var(--text-secondary); cursor: pointer; }
.tabs button.active { color: var(--accent-gold); border-bottom-color: var(--accent-gold); }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; margin-bottom: 8px; color: var(--text-secondary); font-size: 13px; }
.captcha-box { display: flex; gap: 10px; align-items: center; }
.captcha-box .input { flex: 1; min-width: 0; }
.captcha-box img { height: 40px; border-radius: 6px; cursor: pointer; border: 1px solid var(--border-color); }
.btn-block { width: 100%; padding: 14px; margin-top: 10px; }
.btn-link { display: block; width: 100%; margin-top: 12px; background: transparent; border: none; color: var(--text-secondary); cursor: pointer; font-size: 13px; }
.twofa-tip { font-size: 13px; color: var(--text-secondary); line-height: 1.6; margin-bottom: 16px; }
.error { margin-top: 16px; padding: 12px; background: rgba(244,67,54,0.1); border: 1px solid var(--danger); border-radius: 6px; color: var(--danger); text-align: center; }
</style>
