<template>
  <div class="notes-layout">
    <aside class="folders-sidebar">
      <div class="sidebar-header">
        <h2>文件夹</h2>
        <button class="btn-xs primary" @click="createFolder">新建</button>
      </div>
      <div class="folder-item" :class="{ active: currentFolderId === null }" @click="selectFolder(null)">
        <span>全部笔记</span>
      </div>
      <div
        v-for="f in folders"
        :key="f.id"
        class="folder-item"
        :class="{ active: currentFolderId === f.id }"
        @click="selectFolder(f.id)"
      >
        <span class="folder-name">{{ f.name }} ({{ f.note_count || 0 }})</span>
        <span class="folder-actions">
          <button class="icon-btn" title="重命名" @click.stop="renameFolder(f)">✎</button>
          <button class="icon-btn danger" title="删除" @click.stop="removeFolder(f)">×</button>
        </span>
      </div>
      <div v-if="folders.length === 0" class="folder-empty">暂无文件夹</div>
    </aside>

    <div class="notes-page">
      <div class="page-header">
        <h1>{{ pageTitle }}</h1>
      </div>

      <div v-if="listError" class="error-banner">{{ listError }}</div>
      <div v-if="loading" class="loading"><i class="fas fa-spinner fa-spin"></i> 加载中...</div>
      <div v-else-if="notes.length === 0" class="empty">
        <i class="fas fa-sticky-note"></i>
        <p>暂无笔记</p>
        <button class="btn btn-primary" @click="createNote">创建第一篇笔记</button>
      </div>
      <div v-else class="notes-grid">
        <div v-for="note in notes" :key="note.id" class="note-card" @click="openNote(note.id)">
          <h3>{{ note.title || '无标题' }}</h3>
          <p>{{ note.content?.substring(0, 100) || '' }}</p>
          <div class="note-meta">{{ formatDate(note.updated_at) }}</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { storeToRefs } from 'pinia'
import { useNotesStore } from '@/stores/notes'
import { foldersApi } from '@/api'
import dayjs from 'dayjs'
import 'dayjs/locale/zh-cn'

const router = useRouter()
const route = useRoute()
const notesStore = useNotesStore()
const { notes, loading } = storeToRefs(notesStore)
const folders = ref([])
const currentFolderId = ref(null)
const listError = ref('')

const pageTitle = computed(() => {
  if (route.query.search) return `搜索: ${route.query.search}`
  const folder = folders.value.find(f => f.id === currentFolderId.value)
  if (folder) return `文件夹: ${folder.name}`
  return '所有笔记'
})

onMounted(async () => {
  await loadFolders()
  await loadNotes()
})

watch(() => [route.name, route.query.search], async () => {
  currentFolderId.value = null
  await loadNotes()
})

async function loadFolders() {
  try {
    const r = await foldersApi.list()
    if (r.success) folders.value = r.folders || []
  } catch (e) { /* ignore */ }
}

async function loadNotes() {
  listError.value = ''
  // 搜索优先级最高,避免在收藏/归档页搜索时被过滤条件覆盖
  if (route.query.search) {
    const r = await notesStore.searchNotes(route.query.search)
    if (!r || !r.success) listError.value = r?.message || '搜索失败，请稍后重试'
    return
  }
  const filters = {}
  if (route.name === 'Favorites') filters.is_favorite = 1
  else if (route.name === 'Archived') filters.is_archived = 1
  else if (currentFolderId.value !== null) filters.folder_id = currentFolderId.value
  const r = await notesStore.fetchNotes(filters)
  if (!r || !r.success) listError.value = r?.message || '加载失败，请稍后重试'
}

function selectFolder(id) {
  currentFolderId.value = id
  loadNotes()
}

async function createFolder() {
  const name = prompt('请输入文件夹名称')
  if (!name || !name.trim()) return
  const r = await foldersApi.create(name.trim(), null)
  if (r.success) await loadFolders()
  else alert(r.message || '创建失败')
}

async function renameFolder(f) {
  const name = prompt('修改文件夹名称', f.name)
  if (!name || !name.trim()) return
  const r = await foldersApi.update(f.id, { name: name.trim() })
  if (r.success) await loadFolders()
  else alert(r.message || '重命名失败')
}

async function removeFolder(f) {
  if (!confirm(`确定删除文件夹「${f.name}」吗？`)) return
  const r = await foldersApi.delete(f.id)
  if (r.success) {
    if (currentFolderId.value === f.id) currentFolderId.value = null
    await loadFolders()
    await loadNotes()
  } else {
    alert(r.message || '删除失败')
  }
}

function formatDate(d) { return dayjs(d).fromNow() }

async function createNote() {
  const payload = { title: '新建笔记', content: '' }
  if (currentFolderId.value !== null) payload.folder_id = currentFolderId.value
  const r = await notesStore.createNote(payload)
  if (r.success) router.push(`/note/${r.note_id}`)
  else alert(r.message || '创建失败')
}

function openNote(id) { router.push(`/note/${id}`) }
</script>

<style scoped>
.notes-layout { display: flex; gap: 24px; align-items: flex-start; }
.folders-sidebar { width: 220px; flex-shrink: 0; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; }
.sidebar-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.sidebar-header h2 { font-size: 15px; margin: 0; }
.folder-item { display: flex; align-items: center; justify-content: space-between; padding: 8px 10px; border-radius: 6px; cursor: pointer; font-size: 13px; color: var(--text-secondary); margin-bottom: 4px; }
.folder-item:hover { background: var(--hover-bg); }
.folder-item.active { background: var(--hover-bg); color: var(--accent-gold); }
.folder-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.folder-actions { display: none; gap: 4px; }
.folder-item:hover .folder-actions { display: flex; }
.icon-btn { background: transparent; border: none; color: var(--text-secondary); cursor: pointer; font-size: 13px; padding: 0 2px; }
.icon-btn.danger { color: var(--danger); }
.folder-empty { color: var(--text-muted); font-size: 12px; padding: 8px 4px; }
.btn-xs { padding: 4px 8px; font-size: 12px; border: 1px solid var(--border-color); border-radius: 4px; background: var(--hover-bg); color: var(--text-secondary); cursor: pointer; }
.btn-xs.primary { background: var(--accent-gold); color: var(--primary-bg); border-color: var(--accent-gold); }
.notes-page { flex: 1; min-width: 0; max-width: 1400px; }
.page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
.page-header h1 { font-size: 24px; font-weight: 600; }
.error-banner { padding: 12px 16px; margin-bottom: 16px; border: 1px solid var(--danger); border-radius: 8px; color: var(--danger); background: rgba(244,67,54,0.08); font-size: 14px; }
.loading { text-align: center; padding: 60px; color: var(--text-muted); }
.empty { text-align: center; padding: 60px; color: var(--text-muted); }
.empty i { font-size: 48px; margin-bottom: 16px; }
.notes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
.note-card { background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; cursor: pointer; transition: all 0.2s; }
.note-card:hover { border-color: var(--accent-gold); transform: translateY(-2px); }
.note-card h3 { font-size: 16px; margin-bottom: 8px; }
.note-card p { font-size: 13px; color: var(--text-secondary); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.note-meta { font-size: 12px; color: var(--text-muted); margin-top: 12px; }
@media (max-width: 768px) {
  .notes-layout { flex-direction: column; }
  .folders-sidebar { width: 100%; }
}
</style>
