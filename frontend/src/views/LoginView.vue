<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import FloatField from '../components/FloatField.vue'
import { ApiError, api } from '../api'
import { useAuth } from '../stores/auth'

const auth = useAuth()
const router = useRouter()
const phone = ref('')
const password = ref('')
const needPassword = ref(false)
const needOtp = ref(false)
const otp = ref('')
const demoCode = ref('')
const loading = ref(false)
const error = ref('')

async function resend() {
  error.value = ''
  try {
    const d = await api<{ demo_code?: string }>('/otp/request', { method: 'POST', body: { phone: phone.value.trim() } })
    demoCode.value = d.demo_code ?? ''
    otp.value = ''
  } catch (e) { error.value = e instanceof Error ? e.message : 'Không gửi được mã' }
}

async function submit() {
  error.value = ''
  if (!phone.value.trim()) { error.value = 'Vui lòng nhập số điện thoại'; return }
  loading.value = true
  try {
    await auth.login(phone.value.trim(), password.value, otp.value.trim())
    await router.push(auth.homePath)
  } catch (e) {
    if (e instanceof ApiError && e.data.needs_password) needPassword.value = true
    if (e instanceof ApiError && e.data.needs_otp) {
      needOtp.value = true
      if (typeof e.data.demo_code === 'string') demoCode.value = e.data.demo_code
    }
    
    const first = e instanceof ApiError && ((e.data.needs_password && !password.value) || (e.data.needs_otp && !otp.value.trim()))
    error.value = first ? '' : e instanceof Error ? e.message : 'Đăng nhập thất bại'
  } finally { loading.value = false }
}
</script>
<template>
  <div class="wrap">
    <div class="brand"><span class="mark"><AppIcon name="dumbbell" :size="20" /></span><b>Gym<em>MNG</em></b></div>
    <h1>Đăng nhập</h1>
    <p class="sub">Quản lý gói tập, check-in và lịch tập với huấn luyện viên.</p>
    <form @submit.prevent="submit">
      <FloatField v-model="phone" label="Số điện thoại" type="tel" inputmode="tel" autocomplete="tel" />
      <template v-if="needPassword">
        <p class="alert"><AppIcon name="shield" :size="18" />Tài khoản nhân viên, vui lòng nhập mật khẩu.</p>
        <FloatField v-model="password" label="Mật khẩu" type="password" autocomplete="current-password" />
      </template>
      <template v-if="needOtp">
        <p class="alert"><AppIcon name="shield" :size="18" />Mã xác thực gồm 6 số đã được gửi đến số điện thoại của bạn.</p>
        <p v-if="demoCode" class="demo-otp">Bản trình diễn chưa gửi SMS thật. Mã của bạn: <b>{{ demoCode }}</b></p>
        <FloatField v-model="otp" label="Mã xác thực (OTP)" inputmode="numeric" autocomplete="one-time-code" />
        <button type="button" class="lnk" @click="resend">Gửi lại mã</button>
      </template>
      <p v-if="error" class="alert bad" role="alert"><AppIcon name="alert" :size="18" />{{ error }}</p>
      <button class="btn primary block" :disabled="loading">{{ loading ? 'Đang đăng nhập...' : needPassword || needOtp ? 'Đăng nhập' : 'Tiếp tục' }}</button>
    </form>
    <div class="or"><i></i><span>hoặc</span><i></i></div>
    <RouterLink to="/dang-ky" class="btn outline block">Tạo tài khoản</RouterLink>
    
  </div>
</template>
<style scoped>
.wrap { padding-top: 10px; }
.brand { display: flex; align-items: center; gap: 10px; margin-bottom: 44px; font-size: 24px; font-style: italic; letter-spacing: -.5px; color: var(--blue-700); }
.brand em { color: var(--blue); font-style: italic; }
.mark { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 50%; background: var(--blue); color: #fff; font-style: normal; }
h1 { margin: 0 0 8px; font-size: 32px; font-weight: 700; letter-spacing: -.8px; }
.sub { margin: 0 0 28px; font-size: 16px; line-height: 1.5; color: var(--muted); }
.or { display: flex; align-items: center; gap: 12px; margin: 22px 0; color: var(--muted); font-size: 14px; }
.or i { flex: 1; height: 1px; background: var(--line); }
.demo { margin: 28px 0 0; font-size: 12.5px; line-height: 1.6; color: var(--muted); text-align: center; }
.demo b { color: var(--ink); }
.demo-otp { margin: 0 0 12px; padding: 10px 12px; border-radius: 12px; background: var(--warn-bg); font-size: 13px; } .demo-otp b { font-size: 16px; letter-spacing: 2px; }
.lnk { margin: -4px 0 14px; padding: 0; border: 0; background: none; color: var(--blue-700); font-size: 13px; font-weight: 600; cursor: pointer; }
</style>
