<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()
const todos = ref([])
const username = ref('User')

const getTodoKey = () => {
  const email = localStorage.getItem('email')
  if (!email) return null
  return `todos_${email}`
}

const loadTodos = () => {
  const key = getTodoKey()
  if (!key) {
    todos.value = []
    return
  }

  const savedTodos = localStorage.getItem(key)
  todos.value = savedTodos ? JSON.parse(savedTodos) : []
}

const saveTodos = () => {
  const key = getTodoKey()
  if (!key) return
  localStorage.setItem(key, JSON.stringify(todos.value))
}

const toggleTodo = (id) => {
  const item = todos.value.find(t => t.id === id)
  if (item) {
    item.done = !item.done
    saveTodos()
  }
}

const deleteTodo = (id) => {
  todos.value = todos.value.filter(t => t.id !== id)
  saveTodos()
}

const logout = () => {
  localStorage.removeItem('token')
  localStorage.removeItem('role')
  localStorage.removeItem('username')
  router.push('/')
}

const formatDate = (date) => {
  if (!date) return '-'

  const d = new Date(date)
  if (Number.isNaN(d.getTime())) return '-'

  return d.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  })
}

const sortedTodos = computed(() => {
  return [...todos.value].sort((a, b) => a.done - b.done)
})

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
  loadTodos()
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
      <div class="card shadow-sm border-0 rounded-4 p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h5 class="fw-bold mb-0">TO-DO LIST</h5>
          </div>

          <button
            class="btn btn-primary rounded-pill px-4"
            @click="router.push('/todo/add')"
          >
            Tambah
          </button>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 70px;">No</th>
                <th>Daftar Kegiatan</th>
                <th style="width: 140px;">Tanggal</th>
                <th style="width: 140px;">Status</th>
                <th style="width: 170px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="sortedTodos.length === 0">
                <td colspan="5" class="text-center text-muted">Belum ada to-do</td>
              </tr>

              <tr
                v-for="(todo, index) in sortedTodos"
                :key="todo.id"
                :class="todo.done ? 'table-light opacity-75' : ''"
              >
                <td>{{ index + 1 }}</td>

                <td>
                  <span :class="todo.done ? 'text-decoration-line-through text-muted' : 'fw-semibold'">
                    {{ todo.task }}
                  </span>
                </td>

                <td>
                  <small class="text-muted">
                    {{ formatDate(todo.created_at) }}
                  </small>
                </td>

                <td>
                  <button
                    class="btn btn-sm rounded-pill px-3"
                    :class="todo.done ? 'btn-success' : 'btn-secondary'"
                    @click="toggleTodo(todo.id)"
                  >
                    {{ todo.done ? 'Selesai' : 'Proses' }}
                  </button>
                </td>

                <td>
                  <div class="d-flex gap-2">
                    <button
                      class="btn btn-outline-primary btn-sm"
                      @click="router.push(`/todo/edit/${todo.id}`)"
                    >
                      Edit
                    </button>

                    <button
                      class="btn btn-outline-danger btn-sm"
                      @click="deleteTodo(todo.id)"
                    >
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>