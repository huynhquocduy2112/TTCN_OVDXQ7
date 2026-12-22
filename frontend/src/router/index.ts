import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../stores/auth'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import HomeView from '../views/HomeView.vue'
import PlansView from '../views/PlansView.vue'
import BookingView from '../views/BookingView.vue'
import QrView from '../views/QrView.vue'
import MetricsView from '../views/MetricsView.vue'
import ProfileView from '../views/ProfileView.vue'
import StaffView from '../views/StaffView.vue'
import TrainerView from '../views/TrainerView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/dang-nhap', component: LoginView, meta: { public: true } },
    { path: '/dang-ky', component: RegisterView, meta: { public: true } },
    { path: '/', component: HomeView, meta: { tabs: true } },
    { path: '/goi-tap', component: PlansView, meta: { tabs: true } },
    { path: '/dat-lich', component: BookingView, meta: { tabs: true } },
    { path: '/the-qr', component: QrView, meta: { tabs: true } },
    { path: '/chi-so', component: MetricsView, meta: { tabs: true } },
    { path: '/ho-so', component: ProfileView, meta: { tabs: true } },
    { path: '/le-tan', component: StaffView },
    { path: '/pt', component: TrainerView },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuth()
  if (!auth.loaded) await auth.load()

  if (!auth.loggedIn && to.meta.public !== true) return '/dang-nhap'
  if (auth.loggedIn && to.meta.public === true) return auth.homePath
  // Mỗi vai trò chỉ vào đúng khu vực của mình: quầy (lễ tân, admin), lịch dạy (PT), ứng dụng hội viên
  if (auth.loggedIn && to.path !== auth.homePath && (auth.isStaff || auth.isTrainer)) return auth.homePath
  if (auth.loggedIn && !auth.isStaff && !auth.isTrainer && (to.path === '/le-tan' || to.path === '/pt')) return '/'
})

export default router
