<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const email = ref('')
const password = ref('')
const message = ref('')
const router = useRouter()

const login = async () => {
  message.value = ''

  try {
    const { data } = await api.post('/login', {
      email: email.value,
      password: password.value
    })

    if (!data.token) {
      message.value = data.message || 'Login gagal'
      return
    }

    localStorage.setItem('token', data.token)
    localStorage.setItem('role', data.role || data.user?.role || 'user')
    localStorage.setItem('user_id', String(data.user?.id || ''))
    localStorage.setItem('email', data.user?.email || email.value)
    localStorage.setItem('username', data.user?.name || '')

    const role = data.role || data.user?.role
    router.push(role === 'admin' ? '/admin' : '/dashboard')
  } catch (error) {
    message.value =
      error.response?.data?.message || 'Terjadi kesalahan saat login'
    console.error(error)
  }
}
</script>

<template>
  <div
    class="vh-100 d-flex align-items-center justify-content-center position-relative"
    style="background: url('/bg.jpg') center/cover no-repeat;"
  >
    <div
      class="position-absolute top-0 start-0 w-100 h-100"
      style="background: rgba(120,120,120,0.4); backdrop-filter: blur(8px);"
    ></div>

    <div class="container position-relative" style="z-index: 1;">
      <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
          <div class="row shadow rounded-4 overflow-hidden bg-white">
            <div class="col-md-6 d-none d-md-flex flex-column justify-content-center p-5 bg-primary text-white">
              <h2 class="fw-bold">🎓 STUDYUK!</h2>
              <p class="mt-3 mb-0">
                Belajar jadi lebih mudah dan modern. Akses materi, tugas,
                dan dashboard kamu dalam satu platform.
              </p>
            </div>

            <div class="col-md-6 p-5">
              <h4 class="mb-4 text-center fw-bold text-primary">Login</h4>

              <input
                v-model="email"
                type="email"
                class="form-control form-control-lg mb-3 rounded-3"
                placeholder="Email"
              />

              <input
                v-model="password"
                type="password"
                class="form-control form-control-lg mb-3 rounded-3"
                placeholder="Password"
              />

              <button @click="login" class="btn btn-primary w-100 btn-lg rounded-3">
                Login
              </button>

              <p class="text-danger text-center mt-3 mb-0">
                {{ message }}
              </p>

              <p class="text-center mt-3 mb-0">
                Belum punya akun?
                <router-link to="/register" class="text-primary fw-semibold">
                  Register
                </router-link>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>