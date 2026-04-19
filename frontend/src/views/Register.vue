<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const name = ref('')
const email = ref('')
const password = ref('')
const message = ref('')
const router = useRouter()

const register = async () => {
  message.value = ''

  if (!name.value.trim() || !email.value.trim() || !password.value.trim()) {
    message.value = 'Nama, email, dan password wajib diisi'
    return
  }

  try {
    const res = await api.post('/register', {
      name: name.value,
      email: email.value,
      password: password.value
    })

    if (res.data.user) {
      router.push('/')
    } else {
      message.value = res.data.message || 'Gagal register'
    }
  } catch (error) {
    console.error(error)
    message.value =
      error.response?.data?.message || 'Terjadi kesalahan saat register'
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
                Buat akun baru untuk mulai belajar. Semua materi, tugas,
                dan progress kamu ada di satu tempat.
              </p>
            </div>

            <div class="col-md-6 p-5">
              <h4 class="mb-4 text-center fw-bold text-primary">Register</h4>

              <input
                v-model="name"
                type="text"
                class="form-control form-control-lg mb-3 rounded-3"
                placeholder="Nama"
              />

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

              <button @click="register" class="btn btn-primary w-100 btn-lg rounded-3">
                Register
              </button>

              <p class="text-danger text-center mt-3 mb-0">
                {{ message }}
              </p>

              <p class="text-center mt-3 mb-0">
                Sudah punya akun?
                <router-link to="/" class="text-primary fw-semibold">
                  Login
                </router-link>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>