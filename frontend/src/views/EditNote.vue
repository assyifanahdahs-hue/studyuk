<script setup>
import { onMounted, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import api from '@/services/api'

const router = useRouter()
const route = useRoute()

const title = ref('')
const description = ref('')
const message = ref('')

const fetchNote = async () => {
  try {
    const res = await api.get(`/notes/${route.params.id}`)

    title.value = res.data.title
    description.value = res.data.description
  } catch (error) {
    console.error(error)
    message.value =
      error.response?.data?.message || 'Terjadi error saat ambil note'
  }
}

const updateNote = async () => {
  try {
    if (!title.value.trim() || !description.value.trim()) {
      message.value = 'Judul dan deskripsi wajib diisi'
      return
    }

    await api.put(`/notes/${route.params.id}`, {
      title: title.value,
      description: description.value
    })

    router.push('/dashboard')
  } catch (error) {
    console.error(error)
    message.value =
      error.response?.data?.message || 'Terjadi error saat update note'
  }
}

onMounted(() => {
  fetchNote()
})
</script>

<template>
  <div class="bg-light min-vh-100 d-flex align-items-center">
    <div class="container">
      <div class="card shadow-sm border-0 rounded-4 p-4 mx-auto" style="max-width: 600px;">
        <h4 class="fw-bold text-primary mb-3">Edit Catatan</h4>

        <div class="mb-3">
          <label class="form-label">Judul</label>
          <input v-model="title" type="text" class="form-control" placeholder="Masukkan Judul">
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
          <button class="btn btn-primary" @click="updateNote">Update</button>
          <button class="btn btn-secondary" @click="router.push('/dashboard')">Kembali</button>
        </div>
      </div>
    </div>
  </div>
</template>