import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { api, getToken, setToken } from '../api'

export interface User { id: number; name: string; phone: string; role: string }
export interface Member { id: number; member_code: string; qr_code: string }
export interface Plan { id: number; name: string; duration_days: number; price: number; pt_sessions: number; allow_freeze: boolean; max_freeze_days: number; description: string | null }
export interface Membership {
  id: number
  status: string
  start_date: string | null
  end_date: string | null
  pt_sessions_left: number
  frozen_days_used: number
  plan: Plan
}

export const useAuth = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const member = ref<Member | null>(null)
  const membership = ref<Membership | null>(null)
  const loaded = ref(false)

  const loggedIn = computed(() => !!user.value && !!getToken())
  const isStaff = computed(() => user.value?.role === 'receptionist' || user.value?.role === 'admin')
  const isTrainer = computed(() => user.value?.role === 'trainer')
  // trang chủ theo vai trò: hội viên / PT / quầy (lễ tân, admin)
  const homePath = computed(() => (isStaff.value ? '/le-tan' : isTrainer.value ? '/pt' : '/'))
  const firstName = computed(() => user.value?.name.split(' ').pop() ?? '')

  const daysLeft = computed(() => {
    const end = membership.value?.end_date
    if (!end) return 0
    const t = new Date()
    t.setHours(0, 0, 0, 0)
    return Math.max(0, Math.round((new Date(end + 'T00:00:00').getTime() - t.getTime()) / 86400000))
  })

  async function load() {
    if (getToken()) {
      try {
        const d = await api<{ user: User; member: Member | null; membership: Membership | null }>('/me')
        user.value = d.user
        member.value = d.member
        membership.value = d.membership
      } catch {
        setToken(null)
        user.value = null
      }
    }
    loaded.value = true
  }

  async function login(phone: string, password?: string, otp?: string) {
    const d = await api<{ token: string }>('/login', { method: 'POST', body: { phone, password: password || undefined, otp: otp || undefined } })
    setToken(d.token)
    await load()
  }

  async function register(name: string, phone: string) {
    const d = await api<{ token: string }>('/register', { method: 'POST', body: { name, phone } })
    setToken(d.token)
    await load()
  }

  async function logout() {
    try { await api('/logout', { method: 'POST' }) } catch { /* bỏ qua */ }
    setToken(null)
    user.value = null
    member.value = null
    membership.value = null
  }

  return { user, member, membership, loaded, loggedIn, isStaff, isTrainer, homePath, firstName, daysLeft, load, login, register, logout }
})
