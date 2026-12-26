<template>
  <div class="page">
    <h1>标签管理</h1>

    <div class="create-bar">
      <input v-model="newTagName" class="input" placeholder="新标签名称" @keyup.enter="createTag">
      <input v-model="newTagColor" type="color" class="color-input" title="标签颜色">
      <button class="btn btn-primary" @click="createTag">创建标签</button>
    </div>

    <div v-if="tags.length === 0" class="empty">暂无标签，可在上方创建，或在编辑器中给笔记添加标签</div>
    <div v-else class="tags-grid">
      <div
        v-for="tag in tags"
        :key="tag.id"
        class="tag-card"
        :class="{ active: selectedTag?.id === tag.id }"
        :style="{ borderColor: selectedTag?.id === tag.id ? (tag.color || 'var(--accent-gold)') : '' }"
      >
        <div class="tag-main" @click="selectTag(tag)">
          <i class="fas fa-tag" :style="{ color: tag.color || 'var(--accent-gold)' }"></i>
          <span class="tag-name">{{ tag.name }}</span>
          <small>{{ tag.note_count || 0 }} 篇</small>
        </div>
        <div class="tag-actions">
          <button class="btn-xs" title="查看笔记" @click="selectTag(tag)">笔记</button>
          <button class="btn-xs" title="重命名" @click="renameTag(tag)">改名</button>
          <button class="btn-xs danger" title="删除标签" @click="deleteTag(tag)">删除</button>
        </div>
      </div>
    </div>

    <div v-if="selectedTag" class="tag-notes-section">
      <div class="section-header">
        <h2>标签「{{ selectedTag.name }}」下的笔记（{{ tagNotes.length }}）</h2>
        <button class="btn-ghost btn-xs" @click="selectedTag = null; tagNotes = []">收起</button>
      </div>
      <div v-if="notesLoading" class="empty">加载中...</div>
      <div v-else-if="tagNotes.length === 0" class="empty">该标签下暂无笔记</div>
      <div v-else class="notes-list">
        <div v-for="n in tagNotes" :key="n.id" class="note-row" @click="router.push('/note/' + n.id)">
          <span>{{ n.title || '无标题' }}</span>
          <small>{{ formatDate(n.updated_at) }}</small>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { tagsApi } from '@/api'
import dayjs from 'dayjs'

const router = useRouter()
const tags = ref([])
const selectedTag = ref(null)
const tagNotes = ref([])
const newTagName = ref('')
const newTagColor = ref('#d4af37')
const notesLoading = ref(false)

onMounted(loadTags)

async function loadTags() {
  const r = await tagsApi.list()
  if (r.success) {
    tags.value = r.tags || []
    if (selectedTag.value) {
      const found = tags.value.find(t => t.id === selectedTag.value.id)
      if (found) selectedTag.value = found
    }
  } else {
    alert(r.message || '加载标签失败')
  }
}

async function createTag() {
  const name = newTagName.value.trim()
  if (!name) return
  const r = await tagsApi.create({ name, color: newTagColor.value })
  if (r.success) {
    newTagName.value = ''
    await loadTags()
  } else alert(r.message || '创建失败')
}

async function renameTag(tag) {
  const name = prompt('输入新的标签名称', tag.name)
  if (!name || !name.trim() || name.trim() === tag.name) return
  const r = await tagsApi.update({ tag_id: tag.id, name: name.trim(), color: tag.color })
  if (r.success) {
    if (selectedTag.value?.id === tag.id) {
      selectedTag.value.name = name.trim()
    }
    await loadTags()
  } else alert(r.message || '重命名失败')
}

async function deleteTag(tag) {
  if (!confirm(`确定删除标签「${tag.name}」吗？（不会删除笔记本身）`)) return
  const r = await tagsApi.delete(tag.name)
  if (r.success) {
    if (selectedTag.value?.id === tag.id) {
      selectedTag.value = null
      tagNotes.value = []
    }
    await loadTags()
  } else alert(r.message || '删除失败')
}

async function selectTag(tag) {
  selectedTag.value = tag
  notesLoading.value = true
  const r = await tagsApi.getNotesByTag(tag.id, 100, 0)
  notesLoading.value = false
  if (r.success) {
    tagNotes.value = r.notes || []
  } else {
    tagNotes.value = []
    alert(r.message || '加载笔记失败')
  }
}

function formatDate(d) {
  return d ? dayjs(d).format('YYYY-MM-DD HH:mm') : ''
}
</script>

<style scoped>
.page { max-width: 1400px; margin: 0 auto; }
.page h1 { font-size: 24px; margin-bottom: 20px; }
.create-bar { display: flex; gap: 10px; margin-bottom: 24px; align-items: center; }
.input { flex: 1; max-width: 320px; padding: 8px 12px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); }
.color-input { width: 40px; height: 38px; border: 1px solid var(--border-color); border-radius: 6px; background: var(--secondary-bg); cursor: pointer; }
.btn { padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; }
.btn-primary { background: var(--accent-gold); color: var(--primary-bg); }
.empty { text-align: center; padding: 24px; color: var(--text-muted); }
.tags-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
.tag-card { padding: 16px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; transition: all 0.2s; }
.tag-card:hover { transform: translateY(-2px); }
.tag-main { cursor: pointer; text-align: center; }
.tag-main i { font-size: 22px; margin-bottom: 8px; display: block; }
.tag-name { display: block; font-weight: 500; margin-bottom: 4px; }
.tag-main small { font-size: 12px; color: var(--text-muted); }
.tag-actions { display: flex; justify-content: center; gap: 6px; margin-top: 12px; }
.btn-xs { padding: 3px 8px; font-size: 12px; border: 1px solid var(--border-color); border-radius: 4px; background: var(--hover-bg); color: var(--text-secondary); cursor: pointer; }
.btn-xs.danger { color: var(--danger); background: transparent; }
.tag-notes-section { margin-top: 28px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px 20px; }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.section-header h2 { font-size: 16px; margin: 0; }
.note-row { display: flex; justify-content: space-between; padding: 10px 4px; border-bottom: 1px solid var(--border-color); cursor: pointer; font-size: 14px; }
.note-row:hover { color: var(--accent-gold); }
.note-row small { color: var(--text-muted); font-size: 12px; }
</style>
