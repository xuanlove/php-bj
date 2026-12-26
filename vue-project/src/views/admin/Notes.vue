<template>
  <div>
    <div class="admin-nav">
      <router-link to="/admin" class="nav-btn">仪表板</router-link>
      <router-link to="/admin/users" class="nav-btn">用户管理</router-link>
      <router-link to="/admin/notes" class="nav-btn">笔记管理</router-link>
      <router-link to="/admin/settings" class="nav-btn">系统设置</router-link>
      <router-link to="/admin/backup" class="nav-btn">备份管理</router-link>
      <router-link to="/admin/invites" class="nav-btn">邀请码</router-link>
      <router-link to="/" class="nav-btn">返回前台</router-link>
    </div>
    <h2>笔记管理</h2>
    <div v-if="loading" class="loading"><i class="fas fa-spinner fa-spin"></i></div>
    <table v-else class="table">
      <thead><tr><th>ID</th><th>标题</th><th>作者</th><th>类型</th><th>更新</th><th>操作</th></tr></thead>
      <tbody>
        <tr v-for="n in notes" :key="n.id">
          <td>{{ n.id }}</td><td>{{ n.title?.substring(0, 30) || '无标题' }}</td><td>{{ n.username }}</td>
          <td>{{ n.content_type }}</td><td>{{ formatDate(n.updated_at) }}</td>
          <td>
            <button class="btn-sm btn-primary" @click="viewNote(n)">查看</button>
            <button class="btn-sm btn-danger" @click="deleteNote(n.id)">删除</button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- 管理员只读预览弹窗：避免直接跳入普通编辑器因非所有者权限导致空白 -->
    <div v-if="viewingNote" class="modal-overlay" @click.self="viewingNote = null">
      <div class="modal">
        <div class="modal-header">
          <h3>{{ viewingNote.title || '无标题' }}</h3>
          <button class="btn-sm" @click="viewingNote = null">关闭</button>
        </div>
        <p class="meta">作者：{{ viewingNote.username }} · 类型：{{ viewingNote.content_type }} · 更新：{{ formatDate(viewingNote.updated_at) }}</p>
        <pre class="content-pre">{{ viewingNote.content }}</pre>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { adminApi } from '@/api'
import dayjs from 'dayjs'

const notes = ref([])
const loading = ref(false)
const viewingNote = ref(null)

onMounted(async () => {
  loading.value = true
  const r = await adminApi.allNotes()
  if (r.success) notes.value = r.notes || []
  loading.value = false
})

function formatDate(d) { return dayjs(d).format('MM-DD HH:mm') }

function viewNote(n) {
  viewingNote.value = n
}

async function deleteNote(id) {
  if (!confirm('确定删除此笔记？')) return
  const r = await adminApi.deleteNote(id)
  if (r.success) notes.value = notes.value.filter(x => x.id !== id)
  else alert(r.message)
}
</script>
<style scoped>
.admin-nav { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
.nav-btn { padding: 10px 20px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-secondary); text-decoration: none; font-size: 14px; }
.nav-btn:hover { border-color: var(--accent-gold); }
:deep(.router-link-exact-active) { border-color: var(--accent-gold); color: var(--accent-gold); }
h2 { font-size: 20px; margin-bottom: 20px; }
.loading { text-align: center; padding: 40px; color: var(--text-muted); }
.table { width: 100%; border-collapse: collapse; }
.table th, .table td { padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--border-color); }
.table th { color: var(--text-muted); font-size: 12px; text-transform: uppercase; }
.btn-sm { padding: 4px 10px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; margin-right: 4px; background: var(--hover-bg); color: var(--text-secondary); }
.btn-primary { background: var(--accent-gold); color: var(--primary-bg); }
.btn-danger { background: #ef4444; color: #fff; }
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: flex; align-items: center; justify-content: center; z-index: 200; padding: 20px; }
.modal { background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 20px; width: 100%; max-width: 760px; max-height: 85vh; display: flex; flex-direction: column; }
.modal-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.modal-header h3 { font-size: 18px; margin: 0; }
.meta { font-size: 12px; color: var(--text-muted); margin: 8px 0 12px; }
.content-pre { flex: 1; overflow: auto; background: var(--primary-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 14px; font-size: 13px; white-space: pre-wrap; word-break: break-word; margin: 0; }
</style>
