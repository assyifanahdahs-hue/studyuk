<script setup>
import { onMounted, onUnmounted, ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()

const time = ref(0)
const isRunning = ref(false)
const activeDays = ref(0)
const notes = ref([])
const loadingNotes = ref(false)
const username = ref('User')

let interval = null
let syncingDay = false

const getToday = () => {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

const toNumber = (value, fallback = 0) => {
  if (value === null || value === undefined) return fallback
  const num = parseInt(value, 10)
  return Number.isNaN(num) ? fallback : num
}

const getUserKey = () => {
  const email = localStorage.getItem('email') || 'guest'
  return `study_state_${email}`
}

const getDefaultState = () => ({
  date: getToday(),
  time: 0,
  activeDays: 0,
  isRunning: false,
  lastTick: null,
  countedDay: null
})

const loadStudyState = () => {
  try {
    const raw = localStorage.getItem(getUserKey())
    if (!raw) return getDefaultState()

    const parsed = JSON.parse(raw)

    return {
      date: parsed.date || getToday(),
      time: toNumber(parsed.time, 0),
      activeDays: toNumber(parsed.activeDays, 0),
      isRunning: parsed.isRunning === true,
      lastTick: parsed.lastTick ? toNumber(parsed.lastTick, null) : null,
      countedDay: parsed.countedDay || null
    }
  } catch (error) {
    console.error('Gagal load study state:', error)
    return getDefaultState()
  }
}

const saveStudyState = (overrides = {}) => {
  const current = loadStudyState()

  const nextState = {
    ...current,
    date: getToday(),
    time: time.value,
    activeDays: activeDays.value,
    isRunning: isRunning.value,
    lastTick: isRunning.value ? Date.now() : null,
    ...overrides
  }

  localStorage.setItem(getUserKey(), JSON.stringify(nextState))
}

const sendStudyData = async () => {
  try {
    await api.post('/study', {
      study_time: time.value,
      study_days: activeDays.value,
      study_sessions: Math.floor(time.value / 60)
    })
  } catch (error) {
    console.error('Gagal kirim data study:', error)
  }
}

const ensureCountedToday = async () => {
  const today = getToday()
  const state = loadStudyState()

  if (state.countedDay === today) return

  activeDays.value += 1
  saveStudyState({
    countedDay: today,
    activeDays: activeDays.value
  })

  await sendStudyData()
}

const handleDayChange = async () => {
  if (syncingDay) return
  syncingDay = true

  try {
    const today = getToday()
    const state = loadStudyState()

    if (state.date === today) return

    time.value = 0
    isRunning.value = false

    saveStudyState({
      date: today,
      time: 0,
      countedDay: null,
      lastTick: null,
      isRunning: false
    })
  } finally {
    syncingDay = false
  }
}

const fetchNotes = async () => {
  try {
    loadingNotes.value = true
    const res = await api.get('/notes')
    notes.value = res.data
  } catch (error) {
    console.error('Gagal ambil notes:', error)
  } finally {
    loadingNotes.value = false
  }
}

const fetchUserStudy = async () => {
  try {
    const today = getToday()
    const localState = loadStudyState()

    const res = await api.get('/me')
    const data = res.data

    username.value = data?.name || localStorage.getItem('username') || 'User'
    localStorage.setItem('username', username.value)

    const serverDays = toNumber(data?.study_days, 0)

    activeDays.value = Math.max(serverDays, localState.activeDays)

    if (localState.date === today) {
      time.value = localState.time
      isRunning.value = localState.isRunning
    } else {
      time.value = 0
      isRunning.value = false
    }

    saveStudyState({
      date: today,
      time: time.value,
      activeDays: activeDays.value,
      isRunning: isRunning.value,
      countedDay: localState.date === today ? localState.countedDay : null,
      lastTick: isRunning.value ? localState.lastTick : null
    })
  } catch (error) {
    console.error('Gagal ambil study user:', error)
  }
}

const deleteNote = async (id) => {
  try {
    const res = await api.delete(`/notes/${id}`)
    notes.value = notes.value.filter(note => note.id !== id)
    alert(res.data?.message || 'Note berhasil dihapus')
  } catch (error) {
    console.error(error)
    alert(error.response?.data?.message || 'Gagal hapus note')
  }
}

const restoreRunningTimer = async () => {
  await handleDayChange()

  const state = loadStudyState()

  if (!state.isRunning || !state.lastTick) {
    isRunning.value = false
    saveStudyState({
      isRunning: false,
      lastTick: null
    })
    return
  }

  const now = Date.now()
  const diff = Math.floor((now - state.lastTick) / 1000)

  if (diff > 0) {
    time.value = state.time + diff
  } else {
    time.value = state.time
  }

  isRunning.value = true

  saveStudyState({
    time: time.value,
    isRunning: true,
    lastTick: now
  })
}

const startInterval = () => {
  clearInterval(interval)

  interval = setInterval(async () => {
    await handleDayChange()

    if (!isRunning.value) return

    time.value += 1

    saveStudyState({
      time: time.value,
      isRunning: true,
      lastTick: Date.now()
    })

    if (time.value % 10 === 0) {
      await sendStudyData()
    }
  }, 1000)
}

const startTimer = async () => {
  await handleDayChange()

  if (isRunning.value) return

  await ensureCountedToday()

  isRunning.value = true

  saveStudyState({
    isRunning: true,
    lastTick: Date.now(),
    countedDay: loadStudyState().countedDay || getToday()
  })

  startInterval()
}

const pauseTimer = async () => {
  clearInterval(interval)
  interval = null

  isRunning.value = false

  saveStudyState({
    isRunning: false,
    lastTick: null
  })

  await sendStudyData()
}

const toggleTimer = async () => {
  if (isRunning.value) {
    await pauseTimer()
  } else {
    await startTimer()
  }
}

const logout = async () => {
  clearInterval(interval)
  interval = null

  isRunning.value = false

  saveStudyState({
    isRunning: false,
    lastTick: null
  })

  await sendStudyData()

  localStorage.removeItem('token')
  localStorage.removeItem('role')
  localStorage.removeItem('username')
  router.push('/')
}

const formattedTime = computed(() => {
  const hours = Math.floor(time.value / 3600)
  const minutes = Math.floor((time.value % 3600) / 60)
  const seconds = time.value % 60

  const pad = (num) => String(num).padStart(2, '0')

  if (hours > 0) {
    return `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`
  }

  return `${pad(minutes)}:${pad(seconds)}`
})

const statusText = computed(() =>
  isRunning.value ? 'Sedang belajar' : 'Dijeda'
)

const motivasiText = computed(() =>
  isRunning.value
    ? 'Semangat, kamu lagi fokus belajar 🔥'
    : 'Yuk mulai lagi biar progresmu jalan ✨'
)

onMounted(async () => {
  const role = localStorage.getItem('role')
  const token = localStorage.getItem('token')

  if (!token) {
    router.push('/')
    return
  }

  if (role === 'admin') {
    router.push('/admin')
    return
  }

  await fetchUserStudy()
  await fetchNotes()
  await restoreRunningTimer()

  if (isRunning.value) {
    startInterval()
  }
})

onUnmounted(() => {
  clearInterval(interval)
  interval = null

  saveStudyState({
    time: time.value,
    isRunning: isRunning.value,
    lastTick: isRunning.value ? Date.now() : null
  })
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
              <a class="nav-link active fw-semibold">DASHBOARD</a>
            </li>
            <li class="nav-item">
              <router-link to="/todo" class="nav-link fw-semibold">TO-DO</router-link>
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
      <h4 class="text-primary fw-bold mb-2">
        Selamat Belajar, {{ username }}! 👋
      </h4>

      <div class="row g-4 mb-4 mt-1">
        <div class="col-md-4">
          <div class="card shadow-sm border-0 rounded-4 p-4 h-100">
            <small class="text-muted d-block mb-2">HARI AKTIF</small>
            <div class="d-flex justify-content-between align-items-center">
              <h2 class="fw-bold mb-0">{{ activeDays }}</h2>
              <span class="badge bg-primary rounded-pill px-3 py-2">Hari</span>
            </div>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card shadow-sm border-0 rounded-4 p-4 h-100">
            <small class="text-muted d-block mb-2">WAKTU BELAJAR</small>

            <div class="d-flex justify-content-between align-items-start mb-2">
              <h2 class="fw-bold text-primary mb-0">{{ formattedTime }}</h2>

              <span
                class="badge rounded-pill px-3 py-2"
                :class="isRunning ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary'"
              >
                {{ statusText }}
              </span>
            </div>

            <p class="small text-muted mb-4">
              {{ motivasiText }}
            </p>

            <button
              class="btn rounded-pill w-100 fw-semibold"
              :class="isRunning ? 'btn-outline-primary' : 'btn-primary'"
              @click="toggleTimer"
            >
              {{ isRunning ? 'Pause Belajar' : 'Mulai Belajar' }}
            </button>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card shadow-sm border-0 rounded-4 p-4 h-100">
            <small class="text-muted d-block mb-2">REMINDER!</small>

            <div class="d-flex flex-column justify-content-between h-100">
              <h4 class="fw-bold mb-3">Satu Hari Satu Pelajaran!</h4>
              <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 align-self-start">
                Keep going 🚀
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="card shadow-sm border-0 rounded-4 p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h5 class="fw-bold mb-0">CATATAN BELAJAR</h5>
          </div>

          <button
            class="btn btn-primary rounded-pill px-4"
            @click="router.push('/notes/add')"
          >
            Tambah
          </button>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 70px;">No</th>
                <th>Judul</th>
                <th>Deskripsi</th>
                <th style="width: 180px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loadingNotes">
                <td colspan="4" class="text-center text-muted">Loading...</td>
              </tr>

              <tr v-else-if="notes.length === 0">
                <td colspan="4" class="text-center text-muted">Belum ada note</td>
              </tr>

              <tr v-for="(note, index) in notes" :key="note.id">
                <td>{{ index + 1 }}</td>
                <td>{{ note.title }}</td>
                <td>{{ note.description }}</td>
                <td>
                  <div class="d-flex gap-2">
                    <button
                      class="btn btn-outline-primary btn-sm"
                      @click="router.push(`/notes/edit/${note.id}`)"
                    >
                      Edit
                    </button>

                    <button
                      class="btn btn-outline-danger btn-sm"
                      @click="deleteNote(note.id)"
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