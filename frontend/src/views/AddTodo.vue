<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()
const task = ref('')
const username = ref('User')

const getTodoKey = () => {
  const email = localStorage.getItem('email')
  if (!email) return null
  return `todos_${email}`
}

const saveTodo = () => {
  if (!task.value.trim()) {
    alert('Kegiatan tidak boleh kosong')
    return
  }

  const key = getTodoKey()
  if (!key) {
    alert('Session user tidak ditemukan, silakan login lagi')
    router.push('/')
    return
  }

  const savedTodos = localStorage.getItem(key)
  const todos = savedTodos ? JSON.parse(savedTodos) : []

  todos.push({
    id: Date.now(),
    task: task.value.trim(),
    done: false,
    created_at: new Date().toISOString()
  })

  localStorage.setItem(key, JSON.stringify(todos))
  router.push('/todo')
}

const logout = () => {
  localStorage.removeItem('token')
  localStorage.removeItem('role')
  localStorage.removeItem('username')
  // JANGAN hapus email
  router.push('/')
}

onMounted(() => {
  const token = localStorage.getItem('token')
  const role = localStorage.getItem('role')
  const email = localStorage.getItem('email')

  if (!token || !email) {
    router.push('/')
    return
  }

  if (role === 'admin') {
    router.push('/admin')
    return
  }

  username.value = localStorage.getItem('username') || 'User'
})
</script>

<template>
  <div class="bg-light min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary px-4">
      <div class="container-fluid">
        <span class="navbar-brand fw-bold">🎓 STUDYUK!</span>

        <div class="mx-auto">
          <ul class="navbar-nav flex-row gap-4">
            <li class="nav-item">
              <router-link to="/dashboard" class="nav-link fw-semibold">
                DASHBOARD
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/todo" class="nav-link active fw-semibold">
                TO-DO
              </router-link>
            </li>
          </ul>
        </div>

        <div class="d-flex align-items-center gap-3">
          <span class="text-white small">{{ username }}</span>
          <button @click="logout" class="btn btn-light btn-sm rounded-pill px-4">
            Logout
          </button>
        </div>
      </div>
    </nav>

    <div class="container py-5">
      <div class="card shadow-sm border-0 rounded-4 p-4 col-md-6 mx-auto">
        <h4 class="fw-bold mb-4">Tambah Daftar Kegiatan</h4>

        <input
          v-model="task"
          type="text"
          class="form-control form-control-lg mb-3"
          placeholder="Masukkan Daftar Kegiatan"
          @keyup.enter="saveTodo"
        />

        <div class="d-flex gap-2">
          <button @click="saveTodo" class="btn btn-primary rounded-pill px-4">
            Simpan
          </button>
          <button @click="router.push('/todo')" class="btn btn-outline-secondary rounded-pill px-4">
            Batal
          </button>
        </div>
      </div>
    </div>
  </div>
</template>