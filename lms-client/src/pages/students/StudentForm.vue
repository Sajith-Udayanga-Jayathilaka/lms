<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { getStudent, createStudent, updateStudent } from '../../api/students'
import type { CreateStudentPayload } from '../../types/student'
import BaseModal from '../../components/ui/BaseModal.vue'

const route = useRoute()
const router = useRouter()

const studentId = computed(() => {
  const id = route.params.id
  return Number.isFinite(Number(id)) ? Number(id) : null
})

const isEditMode = computed(() => studentId.value !== null)

const form = ref<CreateStudentPayload>({
  name: '',
  email: '',
  phone: '',
  department: '',
  is_active: true,
})

const photoPreview = ref<string | null>(null)
const photoFile = ref<File | null>(null)
const loading = ref(false)
const submitting = ref(false)
const error = ref('')
const successMessage = ref('')

const convertImageToJpeg = (file: File): Promise<File> => {
  return new Promise((resolve, reject) => {
    const reader = new FileReader()

    reader.onload = () => {
      const img = new Image()
      img.onload = () => {
        const canvas = document.createElement('canvas')
        canvas.width = img.width
        canvas.height = img.height

        const ctx = canvas.getContext('2d')
        if (!ctx) {
          reject(new Error('Unable to process image.'))
          return
        }

        ctx.fillStyle = '#ffffff'
        ctx.fillRect(0, 0, canvas.width, canvas.height)
        ctx.drawImage(img, 0, 0)

        canvas.toBlob(
          (blob) => {
            if (!blob) {
              reject(new Error('Unable to convert image to JPEG.'))
              return
            }

            const baseName = file.name.replace(/\.[^/.]+$/, '')
            resolve(new File([blob], `${baseName}.jpg`, { type: 'image/jpeg' }))
          },
          'image/jpeg',
          0.9
        )
      }

      img.onerror = () => reject(new Error('Invalid image file.'))
      img.src = reader.result as string
    }

    reader.onerror = () => reject(new Error('Unable to read image file.'))
    reader.readAsDataURL(file)
  })
}

const loadStudentForEdit = async () => {
  if (!isEditMode.value) return

  loading.value = true
  error.value = ''
  try {
    const student = await getStudent(studentId.value!)
    form.value = {
      name: student.name,
      email: student.email,
      phone: student.phone || '',
      department: student.department || '',
      is_active: student.is_active,
    }
  } catch {
    error.value = 'Unable to load student details.'
  } finally {
    loading.value = false
  }
}

const onPhotoSelected = async (event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]

  if (!file) {
    return
  }

  try {
    const jpegFile = await convertImageToJpeg(file)
    photoFile.value = jpegFile

    const reader = new FileReader()
    reader.onload = (e) => {
      photoPreview.value = e.target?.result as string
    }
    reader.readAsDataURL(jpegFile)
  } catch {
    photoFile.value = null
    photoPreview.value = null
    error.value = 'Unable to process selected image. Please try another file.'
  }
}

const submit = async () => {
  submitting.value = true
  error.value = ''
  successMessage.value = ''

  const payload: CreateStudentPayload = {
    ...form.value,
    photo: photoFile.value || undefined,
  }

  try {
    if (isEditMode.value) {
      await updateStudent(studentId.value!, payload)
      successMessage.value = 'Student updated successfully!'
    } else {
      await createStudent(payload)
      successMessage.value = 'Student registered successfully!'
    }

    setTimeout(() => {
      router.push('/students')
    }, 1500)
  } catch (err: any) {
    console.error('Error details:', err.response?.data)
    error.value = err.response?.data?.message || 'Unable to save student.'
  } finally {
    submitting.value = false
  }
}

const cancel = () => {
  router.push('/students')
}

onMounted(loadStudentForEdit)
</script>

<template>
  <BaseModal
    :title="isEditMode ? 'Edit Student' : 'Register New Student'"
    :description="isEditMode ? 'Update student information and photo.' : 'Add a new student to the system.'"
    size="lg"
    @close="router.push('/students')"
  >
    <div
      v-if="loading"
      class="p-6"
      style="border-radius: 2px; border: 1px solid var(--lib-border); background: var(--lib-surface-inset);"
    >
      <p class="text-sm" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Loading student details...</p>
    </div>

    <div v-else>
      <form @submit.prevent="submit" class="space-y-5">
        <!-- Error Alert -->
        <div
          v-if="error"
          class="p-4"
          style="border-radius: 2px; border: 1px solid rgba(192,57,43,0.30); background: rgba(192,57,43,0.07);"
        >
          <p class="text-sm" style="font-family: var(--lib-font-ui); color: #a93226;">{{ error }}</p>
        </div>

        <!-- Success Alert -->
        <div
          v-if="successMessage"
          class="p-4"
          style="border-radius: 2px; border: 1px solid rgba(45,90,61,0.30); background: var(--lib-accent-soft);"
        >
          <p class="text-sm" style="font-family: var(--lib-font-ui); color: var(--lib-accent-warm);">{{ successMessage }}</p>
        </div>

        <!-- Photo Upload Section -->
        <div class="space-y-3">
          <label class="block text-sm font-semibold" style="font-family: var(--lib-font-ui); color: var(--lib-ink);">Student Photo</label>
          <div class="flex gap-6">
            <!-- Photo Preview -->
            <div
              class="flex h-32 w-32 items-center justify-center border-2 border-dashed"
              style="border-radius: 2px; border-color: var(--lib-border-strong); background: var(--lib-surface-inset);"
            >
              <div v-if="photoPreview" class="w-full h-full">
                <img :src="photoPreview" alt="Photo preview" class="h-full w-full object-cover" style="border-radius: 2px;" />
              </div>
              <div v-else class="text-center">
                <div class="mb-1 text-3xl" style="color: var(--lib-ink-faint);">📷</div>
                <p class="text-xs" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">No photo</p>
              </div>
            </div>

            <!-- Upload Input -->
            <div class="flex-1 flex flex-col justify-center">
              <label class="relative cursor-pointer inline-flex">
                <input
                  type="file"
                  accept="image/jpeg,image/png,image/jpg,image/gif"
                  @change="onPhotoSelected"
                  class="hidden"
                />
                <span
                  class="px-4 py-2.5 text-sm font-semibold transition"
                  style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink-mid);"
                >
                  Choose Photo
                </span>
              </label>
              <p class="mt-2 text-xs" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">
                JPG, PNG, or GIF (converted to JPG, max 2MB)
              </p>
            </div>
          </div>
        </div>

        <!-- Name -->
        <div class="space-y-2">
          <label for="name" class="block text-sm font-semibold" style="font-family: var(--lib-font-ui); color: var(--lib-ink-mid);">Full Name *</label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            placeholder="John Doe"
            required
            class="w-full px-4 py-3 text-sm outline-none transition"
            style="font-family: var(--lib-font-body); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-raised); color: var(--lib-ink);"
          />
        </div>

        <!-- Email -->
        <div class="space-y-2">
          <label for="email" class="block text-sm font-semibold" style="font-family: var(--lib-font-ui); color: var(--lib-ink-mid);">Email Address *</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            placeholder="student@example.com"
            required
            class="w-full px-4 py-3 text-sm outline-none transition"
            style="font-family: var(--lib-font-body); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-raised); color: var(--lib-ink);"
          />
        </div>

        <!-- Phone & Department Row -->
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
          <!-- Phone -->
          <div class="space-y-2">
            <label for="phone" class="block text-sm font-semibold" style="font-family: var(--lib-font-ui); color: var(--lib-ink-mid);">Phone Number</label>
            <input
              id="phone"
              v-model="form.phone"
              type="tel"
              placeholder="+1 (555) 000-0000"
              class="w-full px-4 py-3 text-sm outline-none transition"
              style="font-family: var(--lib-font-body); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-raised); color: var(--lib-ink);"
            />
          </div>

          <!-- Department -->
          <div class="space-y-2">
            <label for="department" class="block text-sm font-semibold" style="font-family: var(--lib-font-ui); color: var(--lib-ink-mid);">Department</label>
            <input
              id="department"
              v-model="form.department"
              type="text"
              placeholder="Computer Science"
              class="w-full px-4 py-3 text-sm outline-none transition"
              style="font-family: var(--lib-font-body); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-raised); color: var(--lib-ink);"
            />
          </div>
        </div>

        <!-- Active Status -->
        <div class="flex items-center">
          <input
            id="is_active"
            v-model="form.is_active"
            type="checkbox"
            class="h-4 w-4 rounded"
            style="border-color: var(--lib-border-strong); accent-color: var(--lib-accent);"
          />
          <label for="is_active" class="ml-2 text-sm" style="font-family: var(--lib-font-ui); color: var(--lib-ink-mid);">Active</label>
        </div>

        <!-- Buttons -->
        <div class="flex gap-3 border-t pt-4" style="border-color: var(--lib-border);">
          <button
            type="submit"
            :disabled="submitting || loading"
            class="inline-flex items-center gap-2 px-6 py-2.5 font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50"
            style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-accent); background: var(--lib-accent);"
          >
            <span v-if="submitting" class="inline-block animate-spin">⏳</span>
            {{ isEditMode ? 'Update Student' : 'Register Student' }}
          </button>
          <button
            type="button"
            @click="cancel"
            :disabled="submitting"
            class="inline-flex items-center gap-2 px-6 py-2.5 font-semibold transition disabled:cursor-not-allowed disabled:opacity-50"
            style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink-mid);"
          >
            Cancel
          </button>
        </div>
      </form>
    </div>
  </BaseModal>
</template>
