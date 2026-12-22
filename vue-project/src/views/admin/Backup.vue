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
    <h2>备份管理</h2>

    <div class="create-panel">
      <h3>新建备份配置</h3>
      <div class="form-grid">
        <input v-model="form.backup_name" class="input" placeholder="配置名称">
        <select v-model="form.storage_type" class="input">
          <option value="ftp">FTP</option>
          <option value="sftp">SFTP</option>
          <option value="aliyun_oss">阿里云 OSS</option>
          <option value="tencent_cos">腾讯云 COS</option>
          <option value="s3">S3 兼容存储</option>
        </select>
        <select v-model="form.backup_frequency" class="input">
          <option value="daily">每天</option>
          <option value="weekly">每周</option>
          <option value="monthly">每月</option>
        </select>
        <input v-model.number="form.retention_count" type="number" min="0" max="100" class="input" placeholder="保留份数">
      </div>

      <div v-if="form.storage_type === 'ftp'" class="form-grid">
        <input v-model="form.ftp_host" class="input" placeholder="FTP 主机">
        <input v-model="form.ftp_port" class="input" placeholder="端口（默认 21）">
        <input v-model="form.ftp_username" class="input" placeholder="用户名">
        <input v-model="form.ftp_password" type="password" class="input" placeholder="密码">
        <input v-model="form.ftp_path" class="input" placeholder="远程路径（默认 /）">
      </div>
      <div v-else-if="form.storage_type === 'sftp'" class="form-grid">
        <input v-model="form.sftp_host" class="input" placeholder="SFTP 主机">
        <input v-model="form.sftp_port" class="input" placeholder="端口（默认 22）">
        <input v-model="form.sftp_username" class="input" placeholder="用户名">
        <input v-model="form.sftp_password" type="password" class="input" placeholder="密码">
        <input v-model="form.sftp_path" class="input" placeholder="远程路径（默认 /）">
      </div>
      <div v-else-if="form.storage_type === 'aliyun_oss'" class="form-grid">
        <input v-model="form.oss_access_key_id" class="input" placeholder="AccessKey ID">
        <input v-model="form.oss_access_key_secret" type="password" class="input" placeholder="AccessKey Secret">
        <input v-model="form.oss_bucket" class="input" placeholder="Bucket">
        <input v-model="form.oss_region" class="input" placeholder="Region">
        <input v-model="form.oss_endpoint" class="input" placeholder="Endpoint（可选）">
      </div>
      <div v-else-if="form.storage_type === 'tencent_cos'" class="form-grid">
        <input v-model="form.cos_secret_id" class="input" placeholder="SecretId">
        <input v-model="form.cos_secret_key" type="password" class="input" placeholder="SecretKey">
        <input v-model="form.cos_bucket" class="input" placeholder="Bucket">
        <input v-model="form.cos_region" class="input" placeholder="Region">
      </div>
      <div v-else class="form-grid">
        <input v-model="form.s3_endpoint" class="input" placeholder="Endpoint（如 https://s3.example.com）">
        <input v-model="form.s3_access_key" class="input" placeholder="Access Key">
        <input v-model="form.s3_secret_key" type="password" class="input" placeholder="Secret Key">
        <input v-model="form.s3_bucket" class="input" placeholder="Bucket">
        <input v-model="form.s3_region" class="input" placeholder="Region（默认 us-east-1）">
      </div>

      <div class="form-actions">
        <button class="btn-sm btn-secondary" @click="testConnection">测试连接</button>
        <button class="btn-sm btn-primary" @click="createConfig">保存配置</button>
      </div>
    </div>

    <div v-if="loading" class="loading"><i class="fas fa-spinner fa-spin"></i></div>
    <div v-else>
      <div v-for="cfg in configs" :key="cfg.id" class="backup-item">
        <div class="backup-info">
          <h3>{{ cfg.backup_name }}</h3>
          <p>类型: {{ cfg.storage_type }} | 频率: {{ cfg.backup_frequency }} | 保留: {{ cfg.retention_count }}份</p>
          <small :class="cfg.enabled ? 'text-success' : 'text-muted'">{{ cfg.enabled ? '已启用' : '已禁用' }}</small>
        </div>
        <div class="backup-actions">
          <button class="btn-sm btn-primary" @click="performBackup(cfg.id)">备份</button>
          <button class="btn-sm btn-secondary" @click="deleteConfig(cfg.id)">删除</button>
        </div>
      </div>
      <div v-if="configs.length === 0" class="empty">暂无备份配置</div>
    </div>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue'
import { adminApi } from '@/api'

const configs = ref([])
const loading = ref(false)
const form = ref({
  backup_name: '', storage_type: 'ftp', backup_frequency: 'weekly', retention_count: 5,
  ftp_host: '', ftp_port: '21', ftp_username: '', ftp_password: '', ftp_path: '/',
  sftp_host: '', sftp_port: '22', sftp_username: '', sftp_password: '', sftp_path: '/',
  oss_access_key_id: '', oss_access_key_secret: '', oss_bucket: '', oss_region: '', oss_endpoint: '',
  cos_secret_id: '', cos_secret_key: '', cos_bucket: '', cos_region: '',
  s3_endpoint: '', s3_access_key: '', s3_secret_key: '', s3_bucket: '', s3_region: 'us-east-1'
})

onMounted(load)

async function load() {
  loading.value = true
  const r = await adminApi.backupConfigs()
  if (r.success) configs.value = r.configs || []
  loading.value = false
}

async function testConnection() {
  const r = await adminApi.testConnection({ ...form.value })
  alert(r.success ? (r.message || '连接成功') : (r.message || '连接失败'))
}

async function createConfig() {
  if (!form.value.backup_name.trim()) { alert('请输入配置名称'); return }
  const r = await adminApi.createBackup({ ...form.value })
  if (r.success) {
    alert('备份配置已创建')
    form.value.backup_name = ''
    await load()
  } else {
    alert(r.message || '创建失败')
  }
}

async function performBackup(id) {
  const r = await adminApi.performBackup(id)
  alert(r.success ? '备份已启动' : r.message)
}

async function deleteConfig(id) {
  if (!confirm('确定删除此备份配置？')) return
  const r = await adminApi.deleteBackup(id)
  if (r.success) configs.value = configs.value.filter(x => x.id !== id)
  else alert(r.message)
}
</script>
<style scoped>
.admin-nav { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
.nav-btn { padding: 10px 20px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-secondary); text-decoration: none; font-size: 14px; }
.nav-btn:hover { border-color: var(--accent-gold); }
:deep(.router-link-exact-active) { border-color: var(--accent-gold); color: var(--accent-gold); }
h2 { font-size: 20px; margin-bottom: 20px; }
.loading, .empty { text-align: center; padding: 40px; color: var(--text-muted); }
.create-panel { background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; padding: 16px; margin-bottom: 24px; }
.create-panel h3 { font-size: 15px; margin-bottom: 12px; }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 10px; }
.input { padding: 8px 10px; background: var(--primary-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 13px; }
.form-actions { display: flex; gap: 8px; margin-top: 8px; }
.backup-item { display: flex; justify-content: space-between; align-items: center; padding: 16px; background: var(--secondary-bg); border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 12px; }
.backup-info h3 { font-size: 16px; margin-bottom: 4px; }
.backup-info p { font-size: 13px; color: var(--text-secondary); margin-bottom: 4px; }
.btn-sm { padding: 4px 10px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; margin-left: 4px; }
.btn-primary { background: var(--accent-gold); color: var(--primary-bg); }
.btn-secondary { background: var(--hover-bg); color: var(--text-secondary); }
.text-success { color: var(--success); }
.text-muted { color: var(--text-muted); }
</style>
