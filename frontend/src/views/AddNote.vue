<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()

const title = ref('')
const description = ref('')
const message = ref('')
const loading = ref(false)

const saveNote = async () => {
  try {
    message.value = ''

    if (!title.value.trim()) {
      message.value = 'Judul wajib diisi'
      return
    }

    loading.value = true

    await api.post('/notes', {
      title: title.value.trim(),
      description: description.value.trim()
    })

    router.push('/dashboard')
  } catch (error) {
    console.error('ERROR FULL:', error)
    console.error('RESPONSE:', error.response)
    console.error('DATA:', error.response?.data)

    message.value =
      error.response?.data?.message ||
      JSON.stringify(error.response?.data?.errors) ||
      'Gagal tambah note'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="bg-light min-vh-100 d-flex align-items-center">
    <div class="container">
      <div
        class="card shadow-sm border-0 rounded-4 p-4 mx-auto"
        style="max-width: 600px;"
      >
        <h4 class="fw-bold text-primary mb-3">Tambah Catatan</h4>

        <form @submit.prevent="saveNote">
          <div class="mb-3">
            <label class="form-label">Judul</label>
            <input
              v-model="title"
              type="text"
              class="form-control"
              placeholder="Masukkan Judul"
            />
          </div>

          <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <textarea
              v-model="description"
              class="form-control"
              rows="4"
              placeholder="Masukkan Deskripsi"
            ></textarea>
          </div>

          <p class="text-danger">{{ message }}</p>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary" :disabled="loading">
              {{ loading ? 'Menyimpan...' : 'Simpan' }}
            </button>
            <button
              type="button"
              class="btn btn-secondary"
              @click="router.push('/dashboard')"
            >
              Kembali
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>