<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import FloatField from '../components/FloatField.vue'
import { useAuth } from '../stores/auth'
import { toast } from '../toast'

const auth = useAuth()
const router = useRouter()
const name = ref('')
const phone = ref('')
const loading = ref(false)
const error = ref('')

async function submit() {
  error.value = ''
  if (!name.value.trim() || !phone.value.trim()) { error.value = 'Vui lòng nhập đủ họ tên và số điện thoại'; return }
  loading.value = true
  try {
    await auth.register(name.value.trim(), phone.value.trim())
    toast('Đăng ký thành công, chào mừng bạn!')
    await router.push('/')
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Đăng ký thất bại'
  } finally { loading.value = false }
}
</script>
<template>
  <div>
    <div class="bar"><RouterLink to="/dang-nhap" class="round" aria-label="Quay lại"><AppIcon name="back" /></RouterLink></div>
    <h1 class="t">Tạo tài khoản</h1>
    <p class="s">Chỉ mất vài giây để trở thành hội viên GymMNG.</p>
    <form @submit.prevent="submit">
      <FloatField v-model="name" label="Họ và tên" autocomplete="name" />
      <FloatField v-model="phone" label="Số điện thoại" type="tel" inputmode="tel" autocomplete="tel" />
      <p v-if="error" class="alert bad" role="alert"><AppIcon name="alert" :size="18" />{{ error }}</p>
      <button class="btn primary block" :disabled="loading">{{ loading ? 'Đang tạo...' : 'Đăng ký' }}</button>
    </form>
  </div>
</template>
<style scoped>
.t { margin: 4px 0 8px; font-size: 32px; font-weight: 700; letter-spacing: -.8px; }
.s { margin: 0 0 26px; font-size: 16px; line-height: 1.5; color: var(--muted); }
</style>
