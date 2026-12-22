<template>
  <div class="shared-note-page">
    <div class="shared-header">
      <h1>PHP笔记系统</h1>
      <p>分享的笔记</p>
    </div>

    <div v-if="loading" class="loading"><i class="fas fa-spinner fa-spin"></i> 加载中...</div>

    <div v-else-if="error" class="error-page">
      <p>{{ error }}</p>
    </div>

    <div v-else-if="needPassword" class="password-form">
      <h2>此分享需要密码访问</h2>
      <input type="password" v-model="password" class="input" placeholder="请输入访问密码" @keyup.enter="verifyPassword">
      <div v-if="pwError" class="error">{{ pwError }}</div>
      <button class="btn btn-primary" @click="verifyPassword">验证</button>
    </div>

    <div v-else-if="note" class="note-content">
      <h2>{{ note.title }}</h2>
      <div class="note-body markdown-preview" v-html="renderedContent"></div>
      <div class="note-footer">
        <span>由 {{ shareInfo?.username || '未知用户' }} 分享</span>
        <span v-if="shareInfo?.view_count">浏览 {{ shareInfo.view_count }} 次</span>
        <span v-if="shareInfo?.created_at">{{ formatDate(shareInfo.created_at) }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { shareApi } from '@/api'
import { renderMarkdown } from '@/utils/markdown'
import dayjs from 'dayjs'
import 'dayjs/locale/zh-cn'

const renderedContent = computed(() => renderMarkdown(note.value?.content || ''))

const route = useRoute()
const token = ref(route.params.token)
const loading = ref(true)
const error = ref('')
const needPassword = ref(false)
const password = ref('')
const pwError = ref('')
const note = ref(null)
const shareInfo = ref(null)

async function loadShare() {
  loading.value = true
  error.value = ''
  needPassword.value = false
  note.value = null
  shareInfo.value = null
  try {
    const r = await shareApi.get(token.value)
    if (!r.success) {
      error.value = r.message || '分享不存在或已过期'
    } else if (r.share?.expired) {
      error.value = '分享链接已过期'
    } else if (r.share?.has_password) {
      needPassword.value = true
      shareInfo.value = r.share
    } else {
      shareInfo.value = r.share
      await loadContent()
    }
  } catch (e) {
    error.value = '加载失败'
  }
  loading.value = false
}

onMounted(loadShare)

// 同组件复用、切换 token 时重新加载
watch(() => route.params.token, (newToken) => {
  if (newToken && newToken !== token.value) {
    token.value = newToken
    loadShare()
  }
})

async function loadContent(pwd) {
  const r = await shareApi.getContent(token.value, pwd || null)
  if (r.success) {
    note.value = r.content
    needPassword.value = false
  } else if (r.requires_password) {
    needPassword.value = true
  } else {
    error.value = r.message
  }
}

async function verifyPassword() {
  pwError.value = ''
  const r = await shareApi.getContent(token.value, password.value)
  if (r.success) {
    note.value = r.content
    needPassword.value = false
  } else {
    pwError.value = r.message || '密码错误'
  }
}

function formatDate(d) { return dayjs(d).format('YYYY-MM-DD HH:mm') }
</script>

<style scoped>
.shared-note-page { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
.shared-header { text-align: center; margin-bottom: 40px; }
.shared-header h1 { font-size: 28px; background: linear-gradient(135deg, var(--accent-gold), var(--accent-copper)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
.shared-header p { color: var(--text-secondary); margin-top: 4px; }
.loading, .error-page { text-align: center; padding: 60px; color: var(--text-muted); }
.error-page { color: var(--danger); }
.password-form { max-width: 400px; margin: 80px auto; text-align: center; }
.password-form h2 { font-size: 20px; margin-bottom: 20px; }
.password-form .input { margin-bottom: 12px; }
.password-form .error { color: var(--danger); margin-bottom: 12px; }
.note-content h2 { font-size: 24px; margin-bottom: 20px; }
.note-body { font-size: 16px; line-height: 1.8; }
.note-footer { display: flex; gap: 20px; margin-top: 40px; padding-top: 20px; border-top: 1px solid var(--border-color); font-size: 13px; color: var(--text-muted); }

/* Markdown 渲染样式（与 NoteEditor 预览一致） */
.markdown-preview :deep(h1) { font-size: 24px; margin: 16px 0 12px; padding-bottom: 8px; border-bottom: 1px solid var(--border-color); }
.markdown-preview :deep(h2) { font-size: 20px; margin: 14px 0 10px; }
.markdown-preview :deep(h3) { font-size: 17px; margin: 12px 0 8px; }
.markdown-preview :deep(p) { margin: 8px 0; line-height: 1.8; }
.markdown-preview :deep(ul), .markdown-preview :deep(ol) { margin: 8px 0; padding-left: 24px; }
.markdown-preview :deep(blockquote) { margin: 10px 0; padding: 8px 16px; border-left: 4px solid var(--accent-gold); background: var(--hover-bg); color: var(--text-secondary); border-radius: 0 6px 6px 0; }
.markdown-preview :deep(a) { color: var(--accent-gold); }
.markdown-preview :deep(table) { width: 100%; border-collapse: collapse; margin: 12px 0; }
.markdown-preview :deep(th), .markdown-preview :deep(td) { padding: 8px 12px; border: 1px solid var(--border-color); text-align: left; }
.markdown-preview :deep(pre) { margin: 12px 0; padding: 14px; background: #0d1117; border: 1px solid var(--border-color); border-radius: 8px; overflow-x: auto; }
.markdown-preview :deep(pre code) { font-family: 'Source Code Pro', monospace; font-size: 13px; line-height: 1.6; white-space: pre; }
.markdown-preview :deep(code.hljs.inline) { font-family: 'Source Code Pro', monospace; padding: 2px 6px; background: var(--hover-bg); border-radius: 4px; color: var(--accent-gold); }
</style>