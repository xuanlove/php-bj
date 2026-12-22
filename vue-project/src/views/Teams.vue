<template>
  <div class="page">
    <!-- 团队列表 -->
    <template v-if="!teamId">
      <h1>团队空间</h1>
      <div class="create-bar">
        <input v-model="newTeam.name" class="input" placeholder="团队名称">
        <input v-model="newTeam.description" class="input" placeholder="团队描述（可选）">
        <button class="btn btn-primary" @click="createTeam">创建团队</button>
      </div>
      <div v-if="loading" class="loading"><i class="fas fa-spinner fa-spin"></i></div>
      <div v-else-if="teams.length === 0" class="empty"><i class="fas fa-users"></i><p>暂无团队，可创建团队或等待管理员邀请</p></div>
      <div v-else class="teams-grid">
        <div v-for="t in teams" :key="t.id" class="team-card" @click="router.push(`/teams/${t.id}`)">
          <h3>{{ t.name }}</h3>
          <p>{{ t.description || '' }}</p>
          <small>{{ t.member_count || '?' }} 名成员 · 我的角色: {{ t.my_role }}</small>
        </div>
      </div>
    </template>

    <!-- 团队详情 -->
    <template v-else>
      <button class="btn btn-ghost back-btn" @click="router.push('/teams')">← 返回团队列表</button>
      <div v-if="loading" class="loading"><i class="fas fa-spinner fa-spin"></i> 加载中...</div>
      <div v-else-if="!team" class="empty">团队不存在或无权访问</div>
      <div v-else>
        <h1>{{ team.name }} <small class="role-tag">{{ team.my_role }}</small></h1>
        <p class="desc">{{ team.description || '暂无描述' }}</p>

        <div class="section">
          <h2>成员（{{ team.members?.length || 0 }}）</h2>
          <div v-for="m in (team.members || [])" :key="m.user_id" class="row">
            <span>{{ m.username }} <small class="role-tag">{{ m.role }}</small></span>
            <button v-if="m.role !== 'owner'" class="btn-sm danger" @click="removeMember(m.user_id)">移除</button>
          </div>
          <div class="inline-form">
            <input v-model="inviteEmail" class="input" placeholder="被邀请人邮箱">
            <select v-model="inviteRole" class="input">
              <option value="member">成员</option>
              <option value="admin">管理员</option>
            </select>
            <button class="btn-sm primary" @click="invite">邀请</button>
          </div>
          <p v-if="inviteToken" class="hint">邀请链接 token（发送给被邀请人注册后使用）：<code>{{ inviteToken }}</code></p>
        </div>

        <div class="section">
          <h2>团队文件夹</h2>
          <div v-for="f in (team.folders || [])" :key="f.id" class="row">{{ f.name }}</div>
          <div class="inline-form">
            <input v-model="newFolder" class="input" placeholder="新文件夹名称">
            <button class="btn-sm primary" @click="createFolder">创建文件夹</button>
          </div>
        </div>

        <div class="section">
          <h2>团队笔记（{{ teamNotes.length }}）</h2>
          <div v-if="teamNotes.length === 0" class="empty-inline">暂无共享到团队的笔记</div>
          <div v-for="n in teamNotes" :key="n.id" class="row clickable" @click="router.push(`/note/${n.id}`)">
            <span>{{ n.title }}</span>
            <small>{{ n.permission }} · {{ n.owner_name }}</small>
          </div>
          <div class="inline-form">
            <input v-model="shareNoteId" class="input" placeholder="要共享的笔记 ID">
            <select v-model="sharePermission" class="input">
              <option value="read">只读</option>
              <option value="edit">可编辑</option>
            </select>
            <button class="btn-sm primary" @click="shareNote">共享到团队</button>
          </div>
        </div>

        <button v-if="team.my_role === 'owner'" class="btn btn-danger" @click="deleteTeam">删除团队</button>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { teamsApi } from '@/api'

const route = useRoute()
const router = useRouter()
const teamId = computed(() => route.params.id || null)

const teams = ref([])
const team = ref(null)
const teamNotes = ref([])
const loading = ref(false)
const newTeam = ref({ name: '', description: '' })
const inviteEmail = ref('')
const inviteRole = ref('member')
const inviteToken = ref('')
const newFolder = ref('')
const shareNoteId = ref('')
const sharePermission = ref('read')

onMounted(load)
watch(teamId, load)

async function load() {
  loading.value = true
  inviteToken.value = ''
  if (teamId.value) {
    await loadTeam(teamId.value)
  } else {
    team.value = null
    teamNotes.value = []
    const r = await teamsApi.list()
    teams.value = r.success ? (r.teams || []) : []
  }
  loading.value = false
}

async function loadTeam(id) {
  const [r, n] = await Promise.all([teamsApi.get(id), teamsApi.getNotes(id)])
  team.value = r.success ? r.team : null
  teamNotes.value = n.success ? (n.notes || []) : []
}

async function createTeam() {
  if (!newTeam.value.name.trim()) { alert('请输入团队名称'); return }
  const r = await teamsApi.create({ name: newTeam.value.name.trim(), description: newTeam.value.description.trim() })
  if (r.success) {
    newTeam.value = { name: '', description: '' }
    await load()
  } else alert(r.message || '创建失败')
}

async function invite() {
  if (!inviteEmail.value.trim()) { alert('请输入邮箱'); return }
  const r = await teamsApi.invite(teamId.value, { email: inviteEmail.value.trim(), role: inviteRole.value })
  if (r.success) {
    inviteToken.value = r.invite_token || ''
    inviteEmail.value = ''
    await loadTeam(teamId.value)
    if (!r.invite_token) alert('成员已加入团队')
  } else alert(r.message || '邀请失败')
}

async function removeMember(uid) {
  if (!confirm('确定移除该成员？')) return
  const r = await teamsApi.removeMember(teamId.value, uid)
  if (r.success) await loadTeam(teamId.value)
  else alert(r.message || '移除失败')
}

async function createFolder() {
  if (!newFolder.value.trim()) return
  const r = await teamsApi.createFolder(teamId.value, { name: newFolder.value.trim() })
  if (r.success) {
    newFolder.value = ''
    await loadTeam(teamId.value)
  } else alert(r.message || '创建失败')
}

async function shareNote() {
  const nid = Number(shareNoteId.value)
  if (!nid) { alert('请输入有效的笔记 ID'); return }
  const r = await teamsApi.shareNote(nid, teamId.value, sharePermission.value)
  if (r.success) {
    shareNoteId.value = ''
    await loadTeam(teamId.value)
  } else alert(r.message || '共享失败')
}

async function deleteTeam() {
  if (!confirm('确定删除该团队？此操作不可恢复')) return
  const r = await teamsApi.delete(teamId.value)
  if (r.success) router.push('/teams')
  else alert(r.message || '删除失败')
}
</script>

<style scoped>
.page { max-width: 1000px; margin: 0 auto; }
h1 { font-size: 24px; margin-bottom: 16px; }
.desc { color: var(--text-secondary); margin-bottom: 20px; }
.create-bar { display: flex; gap: 10px; margin-bottom: 24px; flex-wrap: wrap; }
.create-bar .input { flex: 1; min-width: 160px; }
.input { padding: 8px 12px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 14px; }
.btn { padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-size: 14px; }
.btn-primary { background: var(--accent-gold); color: var(--primary-bg); }
.btn-ghost { background: transparent; color: var(--text-secondary); padding-left: 0; }
.btn-danger { background: #ef4444; color: #fff; }
.btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--hover-bg); color: var(--text-secondary); cursor: pointer; }
.btn-sm.primary { background: var(--accent-gold); color: var(--primary-bg); border-color: var(--accent-gold); }
.btn-sm.danger { color: var(--danger); border-color: var(--danger); background: transparent; }
.back-btn { margin-bottom: 16px; }
.loading, .empty { text-align: center; padding: 60px; color: var(--text-muted); }
.empty i { font-size: 48px; margin-bottom: 16px; display: block; }
.empty-inline { color: var(--text-muted); font-size: 13px; padding: 8px 0; }
.teams-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
.team-card { padding: 20px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; cursor: pointer; }
.team-card:hover { border-color: var(--accent-gold); }
.team-card h3 { font-size: 16px; margin-bottom: 8px; }
.team-card p { font-size: 13px; color: var(--text-secondary); margin-bottom: 8px; }
.team-card small { font-size: 12px; color: var(--text-muted); }
.role-tag { font-size: 11px; padding: 2px 6px; border-radius: 4px; background: var(--hover-bg); color: var(--accent-gold); vertical-align: middle; }
.section { background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 18px; margin-bottom: 18px; }
.section h2 { font-size: 16px; margin-bottom: 12px; }
.row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--border-color); font-size: 14px; }
.row:last-of-type { border-bottom: none; }
.row.clickable { cursor: pointer; }
.row.clickable:hover { color: var(--accent-gold); }
.row small { color: var(--text-muted); }
.inline-form { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }
.inline-form .input { flex: 1; min-width: 120px; }
.hint { margin-top: 8px; font-size: 12px; color: var(--text-secondary); word-break: break-all; }
</style>
