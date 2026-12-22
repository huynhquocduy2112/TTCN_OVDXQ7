<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { fmtDate, statusLabel } from '../format'
import { useAuth } from '../stores/auth'

const auth = useAuth()
const router = useRouter()
const confirm = ref(false)
const initials = computed(() => (auth.user?.name ?? '').split(' ').filter(Boolean).slice(-2).map((w) => w.charAt(0)).join('').toUpperCase())
const menu = [
  { to: '/goi-tap', icon: 'dumbbell', label: 'Gói tập của tôi' },
  { to: '/the-qr', icon: 'qr', label: 'Thẻ hội viên & check-in' },
  { to: '/chi-so', icon: 'chart', label: 'Chỉ số cơ thể' },
  { to: '/dat-lich', icon: 'calendar', label: 'Lịch tập với PT' },
]
async function logout() { await auth.logout(); confirm.value = false; await router.push('/dang-nhap') }
</script>
<template>
  <div>
    <header class="bar"><h1>Hồ sơ</h1></header>
    <section class="card me">
      <div class="avatar">{{ initials }}</div>
      <div class="who"><strong>{{ auth.user?.name }}</strong><span>{{ auth.user?.phone }}</span></div>
    </section>
    <span v-if="auth.membership" class="chip ok st">{{ statusLabel(auth.membership.status) }} · hết hạn {{ fmtDate(auth.membership.end_date) }}</span>

    <h3 class="sec">Tài khoản</h3>
    <section class="card list">
      <div class="row"><div class="tx">Mã hội viên<small>{{ auth.member?.member_code ?? '—' }}</small></div></div>
      <div class="row"><div class="tx">Gói hiện tại<small>{{ auth.membership?.plan.name ?? 'Chưa có' }}</small></div></div>
    </section>

    <h3 class="sec">Tiện ích</h3>
    <section class="card list">
      <RouterLink v-for="m in menu" :key="m.to" :to="m.to" class="row">
        <span class="ic"><AppIcon :name="m.icon" :size="20" /></span>
        <div class="tx">{{ m.label }}</div>
        <AppIcon name="chevron" :size="18" class="go" />
      </RouterLink>
    </section>

    <button class="btn danger block" @click="confirm = true"><AppIcon name="logout" :size="20" />Đăng xuất</button>

    <BottomSheet :open="confirm" title="Đăng xuất?" @close="confirm = false">
      <p class="q">Bạn sẽ cần nhập lại số điện thoại để đăng nhập.</p>
      <div class="two"><button class="btn outline" @click="confirm = false">Ở lại</button><button class="btn danger" @click="logout">Đăng xuất</button></div>
    </BottomSheet>
  </div>
</template>
<style scoped>
.me { display: flex; align-items: center; gap: 14px; margin-bottom: 10px; }
.who { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
.who strong { font-size: 17px; } .who span { font-size: 13px; color: var(--muted); }
.st { margin: 0 0 4px 4px; }
.q { margin: 0 0 18px; font-size: 14px; color: var(--muted); }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
</style>
