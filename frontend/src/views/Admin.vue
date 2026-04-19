<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

import { Line } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  LineElement,
  PointElement,
  CategoryScale,
  LinearScale
} from 'chart.js'

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  LineElement,
  PointElement,
  CategoryScale,
  LinearScale
)

const router = useRouter()
const users = ref([])
const loading = ref(false)

const selectedUser = ref('')
const selectedType = ref('daily')
const chartRows = ref([])
const loadingChart = ref(false)

const fetchUsers = async () => {
  try {
    loading.value = true

    const token = localStorage.getItem('token')
    const role = localStorage.getItem('role')

    if (!token) {
      router.push('/')
      return
    }

    if (role !== 'admin') {
      router.push('/dashboard')
      return
    }

    const res = await api.get('/users')
    users.value = Array.isArray(res.data) ? res.data : []

    const firstStudent = users.value.find(u => u.role !== 'admin')
    if (firstStudent) {
      selectedUser.value = firstStudent.id
    }
  } catch (error) {
    console.error('Gagal ambil users:', error)
  } finally {
    loading.value = false
  }
}

const fetchChart = async () => {
  if (!selectedUser.value) {
    chartRows.value = []
    return
  }

  try {
    loadingChart.value = true

    const res = await api.get(`/admin/study-chart/${selectedUser.value}`, {
      params: { type: selectedType.value }
    })

    chartRows.value = Array.isArray(res.data) ? res.data : []
  } catch (error) {
    console.error('Gagal ambil chart:', error.response?.data || error)
    chartRows.value = []
  } finally {
    loadingChart.value = false
  }
}

onMounted(async () => {
  await fetchUsers()
  await fetchChart()
})

watch([selectedUser, selectedType], () => {
  fetchChart()
})

const logout = () => {
  localStorage.removeItem('token')
  localStorage.removeItem('role')
  localStorage.removeItem('username')
  router.push('/')
}

const students = computed(() =>
  users.value.filter(u => u.role !== 'admin')
)

const totalMurid = computed(() => students.value.length)

const muridAktif = computed(() =>
  students.value.filter(u => (u.study_time || 0) > 0).length
)

const persentaseAktif = computed(() => {
  if (totalMurid.value === 0) return 0
  return Math.round((muridAktif.value / totalMurid.value) * 100)
})

const getLatestStudyDate = (user) => {
  if (!Array.isArray(user.study_histories) || user.study_histories.length === 0) {
    return '-'
  }

  const sorted = [...user.study_histories].sort(
    (a, b) => new Date(b.study_date || b.date) - new Date(a.study_date || a.date)
  )

  return sorted[0]?.study_date || sorted[0]?.date || '-'
}

const formatDate = (dateString) => {
  if (!dateString || dateString === '-') return '-'

  const [year, month, day] = dateString.split('-')
  const bulanIndo = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ]

  return `${Number(day)} ${bulanIndo[Number(month) - 1]} ${year}`
}

const studentStats = computed(() =>
  students.value.map(u => ({
    ...u,
    hari: u.study_days || 0,
    detik: u.study_time || 0,
    jumlah_note: u.notes_count || 0,
    tanggal_belajar: formatDate(getLatestStudyDate(u))
  }))
)

const getStatus = (u) => {
  if (u.detik >= 600) return 'Sangat Aktif'
  if (u.detik > 0) return 'Aktif'
  return 'Belum'
}

const getBadge = (u) => {
  if (u.detik >= 600) return 'bg-success'
  if (u.detik > 0) return 'bg-primary'
  return 'bg-secondary'
}

const formatChartDate = (dateString) => {
  if (!dateString) return ''

  const [year, month, day] = dateString.split('-')
  const bulanIndo = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ]

  return `${Number(day)} ${bulanIndo[Number(month) - 1]} ${year}`
}

const selectedUserName = computed(() => {
  const found = students.value.find(u => u.id === selectedUser.value)
  return found ? found.name : 'Murid'
})

const chartData = computed(() => ({
  labels: chartRows.value.map(item =>
    selectedType.value === 'daily'
      ? formatChartDate(item.label)
      : item.label
  ),
  datasets: [
    {
      label: `Durasi Belajar ${selectedUserName.value} (detik)`,
      data: chartRows.value.map(item => item.total),
      tension: 0.4,
      fill: false
    }
  ]
}))

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      display: true
    }
  },
  scales: {
    y: {
      beginAtZero: true
    }
  }
}
</script>

<template>
  <div class="bg-light min-vh-100">
    <nav class="navbar navbar-dark bg-primary px-4 shadow-sm">
      <span class="navbar-brand fw-bold">🎓 STUDYUK!</span>

      <div class="ms-auto d-flex align-items-center">
        <span class="text-white me-3 fw-semibold">ADMIN</span>
        <button class="btn btn-light btn-sm rounded-pill px-3" @click="logout">
          Logout
        </button>
      </div>
    </nav>

    <div class="container py-4">
      <h4 class="fw-bold text-primary mb-4">DASHBOARD ADMIN</h4>

      <div class="row g-4 mb-4">
        <div class="col-md-4">
          <div class="card border-0 shadow-sm rounded-4 text-center p-3">
            <h6 class="text-muted">Total Murid</h6>
            <h2 class="fw-bold text-primary">{{ totalMurid }}</h2>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card border-0 shadow-sm rounded-4 text-center p-3">
            <h6 class="text-muted">Murid Aktif</h6>
            <h2 class="fw-bold text-success">{{ muridAktif }}</h2>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card border-0 shadow-sm rounded-4 text-center p-3">
            <h6 class="text-muted">Persentase Aktif</h6>
            <h2 class="fw-bold text-info">{{ persentaseAktif }}%</h2>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex justify-content-between mb-2">
          <h6 class="fw-bold">Progress Murid Belajar</h6>
          <span class="fw-bold text-primary">{{ persentaseAktif }}%</span>
        </div>

        <div class="progress" style="height: 20px;">
          <div
            class="progress-bar progress-bar-striped progress-bar-animated"
            :style="{ width: persentaseAktif + '%' }"
          >
            {{ persentaseAktif }}%
          </div>
        </div>

        <small class="text-muted mt-2 d-block">
          {{ muridAktif }} dari {{ totalMurid }} murid sudah belajar
        </small>
      </div>

      <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <h5 class="fw-bold mb-3">Statistik Belajar</h5>

        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Tanggal Belajar</th>
                <th>Hari</th>
                <th>Waktu</th>
                <th>Jumlah Note</th>
                <th>Status</th>
              </tr>
            </thead>

            <tbody>
              <tr v-if="loading">
                <td colspan="8" class="text-center text-muted">Loading...</td>
              </tr>

              <tr v-else-if="studentStats.length === 0">
                <td colspan="8" class="text-center text-muted">Belum ada data</td>
              </tr>

              <tr v-for="(u, index) in studentStats" :key="u.id">
                <td>{{ index + 1 }}</td>
                <td class="fw-semibold">{{ u.name }}</td>
                <td>{{ u.email }}</td>
                <td>{{ u.tanggal_belajar }}</td>
                <td>{{ u.hari }} hari</td>
                <td>{{ u.detik }} detik</td>
                <td>{{ u.jumlah_note }}</td>
                <td>
                  <span class="badge rounded-pill" :class="getBadge(u)">
                    {{ getStatus(u) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
          <h5 class="fw-bold mb-0">Grafik Belajar</h5>

          <div class="d-flex gap-2 flex-wrap">
            <select v-model="selectedUser" class="form-select">
              <option disabled value="">Pilih Murid</option>
              <option v-for="u in students" :key="u.id" :value="u.id">
                {{ u.name }}
              </option>
            </select>

            <select v-model="selectedType" class="form-select">
              <option value="daily">Per Hari</option>
              <option value="monthly">Per Bulan</option>
              <option value="yearly">Per Tahun</option>
            </select>
          </div>
        </div>

        <p class="text-muted mb-3">
          Menampilkan grafik belajar <strong>{{ selectedUserName }}</strong>
        </p>

        <div v-if="loadingChart" class="text-center text-muted py-5">
          Loading...
        </div>

        <div v-else-if="chartRows.length === 0" class="text-center text-muted py-5">
          Belum ada data grafik
        </div>

        <div v-else style="height: 300px;">
          <Line :data="chartData" :options="chartOptions" />
        </div>
      </div>
    </div>
  </div>
</template>
