<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AppIcon from './components/AppIcon.vue'
import ToastHost from './components/ToastHost.vue'

const route = useRoute()
// thu nhỏ cả khung iPhone cho vừa chiều cao cửa sổ trình duyệt (chỉ áp dụng trên máy tính)
const zoom = ref(1)
function fit() {
  zoom.value = window.innerWidth <= 430 ? 1 : Math.min(1, (window.innerHeight - 24) / 868)
}
onMounted(() => { fit(); window.addEventListener('resize', fit) })
onBeforeUnmount(() => window.removeEventListener('resize', fit))
const showTabs = computed(() => route.meta.tabs === true)
const tabs = [
  { to: '/', icon: 'home', label: 'Trang chủ' },
  { to: '/goi-tap', icon: 'dumbbell', label: 'Gói tập' },
  { to: '/the-qr', icon: 'qr', label: 'Thẻ QR' },
  { to: '/chi-so', icon: 'chart', label: 'Chỉ số' },
  { to: '/ho-so', icon: 'user', label: 'Hồ sơ' },
]
</script>

<template>
  <div class="device" :style="{ zoom }">
    <i class="side s1"></i><i class="side s2"></i><i class="side s3"></i><i class="side pw"></i>
    <div id="phone">
      <div class="status" :class="{ light: route.path === '/dang-nhap' }" aria-hidden="true">
        <b class="clock">9:41</b>
        <span class="isl"></span>
        <span class="ind">
          <svg width="18" height="12" viewBox="0 0 18 12"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
          <svg width="17" height="12" viewBox="0 0 17 12" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M1.5 4.2a10 10 0 0114 0M4 7a6.3 6.3 0 019 0"/><circle cx="8.5" cy="10" r="1.2" fill="currentColor" stroke="none"/></svg>
          <svg width="27" height="13" viewBox="0 0 27 13"><rect x=".5" y=".5" width="22" height="12" rx="3.8" fill="none" stroke="currentColor" opacity=".4"/><rect x="2" y="2" width="19" height="9" rx="2.6" fill="currentColor"/><path d="M24 4.5v4c.9-.3 1.6-1.1 1.6-2s-.7-1.7-1.6-2z" fill="currentColor" opacity=".45"/></svg>
        </span>
      </div>
      <ToastHost />
      <main class="scroll" :class="{ pad: showTabs }">
        <RouterView v-slot="{ Component }">
          <Transition name="page" mode="out-in"><component :is="Component" /></Transition>
        </RouterView>
      </main>
      <nav v-if="showTabs" class="tabs">
        <RouterLink v-for="t in tabs" :key="t.to" :to="t.to" class="tab" active-class="on" exact-active-class="on">
          <AppIcon :name="t.icon" :size="23" /><span>{{ t.label }}</span>
        </RouterLink>
      </nav>
      <i class="homebar" aria-hidden="true"></i>
    </div>
  </div>
</template>

<style>
:root {
  --blue: #0070e0; --blue-600: #0057b8; --blue-700: #003087; --blue-100: #e3eefb; --blue-50: #f2f7fd;
  --ink: #001435; --muted: #5e6c84; --line: #d9dee5; --bg: #ffffff; --soft: #f5f7fa; --card: #ffffff;
  --ok: #0e7c4a; --ok-bg: #e2f5ec; --warn: #8a5a00; --warn-bg: #fff2d4; --bad: #c4272d; --bad-bg: #fdeaea;
  --shadow: none; --blue-dark: var(--blue-700);
}
* { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
html, body { margin: 0; min-height: 100%; }
body { display: flex; justify-content: center; align-items: center; min-height: 100dvh; padding: 12px; background: #e6ebf1; font-family: 'Figtree Variable', 'PayPal Sans', -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'Segoe UI', Roboto, sans-serif; color: var(--ink); -webkit-font-smoothing: antialiased; }
a { color: inherit; text-decoration: none; }
button, input, select { font: inherit; color: inherit; }
button { cursor: pointer; }

/* khung iPhone (chỉ hiện trên màn hình máy tính) */
.device { --safe-top: 54px; position: relative; flex: none; padding: 12px; border-radius: 68px; background: #2a2e35; box-shadow: inset 0 0 0 2px #6b717b, inset 0 0 0 4px #14171c, 0 30px 60px rgba(0, 20, 53, .3); }
.side { position: absolute; width: 4px; border-radius: 2px; background: #3a3f48; }
.s1 { left: -3px; top: 118px; height: 30px; } .s2 { left: -3px; top: 176px; height: 58px; } .s3 { left: -3px; top: 246px; height: 58px; }
.pw { right: -3px; top: 208px; height: 92px; }
#phone { position: relative; width: 390px; height: 844px; overflow: hidden; border-radius: 56px; background: var(--bg); box-shadow: 0 0 0 3px #000; isolation: isolate; }
.status { position: absolute; top: 0; left: 0; right: 0; z-index: 70; height: var(--safe-top); display: flex; align-items: center; justify-content: space-between; padding: 6px 34px 0 40px; color: var(--ink); pointer-events: none; }
.status.light { color: var(--ink); }
.clock { font-size: 16.5px; font-weight: 700; letter-spacing: -.2px; }
.isl { position: absolute; left: 50%; top: 11px; width: 118px; height: 34px; margin-left: -59px; border-radius: 20px; background: #000; }
.ind { display: flex; align-items: center; gap: 6px; } .ind svg { fill: currentColor; }
.homebar { position: absolute; left: 50%; bottom: 8px; z-index: 70; width: 134px; height: 5px; margin-left: -67px; border-radius: 3px; background: var(--ink); opacity: .85; pointer-events: none; }
@media (max-width: 500px) {
  body { display: block; padding: 0; background: var(--bg); }
  .device { --safe-top: 0px; width: 100%; padding: 0; border-radius: 0; background: none; box-shadow: none; zoom: 1 !important; }
  .side, .status, .homebar { display: none; }
  #phone { width: 100%; height: 100dvh; border-radius: 0; box-shadow: none; }
}
.scroll { height: 100%; overflow-y: auto; padding: calc(var(--safe-top) + 14px) 20px 28px; scrollbar-width: none; }
.scroll::-webkit-scrollbar { display: none; }
.scroll.pad { padding-bottom: 108px; }

.tabs { position: absolute; left: 0; right: 0; bottom: 0; display: flex; padding: 6px 6px 24px; background: #fff; border-top: 1px solid var(--line); }
.tab { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 3px; padding: 6px 0; color: #6b7a90; font-size: 10.5px; font-weight: 600; }
.tab.on { color: var(--blue); }
.tab.on svg { stroke-width: 2.3; }

.page-enter-active, .page-leave-active { transition: opacity .15s; }
.page-enter-from, .page-leave-to { opacity: 0; }

.bar { display: flex; align-items: center; gap: 12px; margin: 0 0 20px; }
.bar h1 { margin: 0; font-size: 26px; font-weight: 700; letter-spacing: -.4px; }
.bar .sp { flex: 1; }
.round { display: grid; place-items: center; width: 42px; height: 42px; border: 0; border-radius: 50%; background: var(--soft); color: var(--ink); }
.card { margin-bottom: 14px; padding: 16px; border: 1px solid var(--line); border-radius: 16px; background: var(--card); }
.card h2 { margin: 0 0 10px; font-size: 16px; font-weight: 700; }
.sec { margin: 26px 0 10px; font-size: 19px; font-weight: 700; letter-spacing: -.2px; color: var(--ink); }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 50px; padding: 0 24px; border: 1.5px solid transparent; border-radius: 999px; background: #fff; color: var(--ink); font-size: 16px; font-weight: 600; transition: background .15s, transform .1s; }
.btn:active { transform: scale(.98); }
.btn:disabled { opacity: .45; cursor: not-allowed; }
.btn.primary { background: var(--blue); color: #fff; } .btn.primary:active:not(:disabled) { background: var(--blue-600); }
.btn.soft { background: var(--blue-100); color: var(--blue-700); }
.btn.outline { background: #fff; border-color: var(--blue); color: var(--blue); }
.btn.danger { background: #fff; border-color: var(--bad); color: var(--bad); }
.btn.block { display: flex; width: 100%; }
.btn.sm { height: 38px; padding: 0 16px; font-size: 14px; }

.chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; background: var(--blue-100); color: var(--blue-700); font-size: 12px; font-weight: 600; white-space: nowrap; }
.chip.ok { background: var(--ok-bg); color: var(--ok); } .chip.warn { background: var(--warn-bg); color: var(--warn); }
.chip.bad { background: var(--bad-bg); color: var(--bad); } .chip.on-blue { background: rgba(255, 255, 255, .18); color: #fff; }

.field { display: block; margin-bottom: 14px; }
.field > span { display: block; margin: 0 0 6px 2px; font-size: 13px; font-weight: 600; color: var(--muted); }
.input { display: flex; align-items: center; gap: 10px; height: 54px; padding: 0 14px; border: 1px solid #8a96a8; border-radius: 12px; background: #fff; color: var(--muted); transition: box-shadow .12s, border-color .12s; }
.input:focus-within { border-color: var(--blue); box-shadow: 0 0 0 1px var(--blue); color: var(--blue); }
.input input { flex: 1; min-width: 0; height: 100%; border: 0; outline: 0; background: transparent; font-size: 16px; color: var(--ink); }
.alert { display: flex; gap: 10px; margin: 0 0 14px; padding: 12px 14px; border-radius: 12px; font-size: 14px; line-height: 1.45; background: var(--blue-50); color: var(--blue-700); }
.alert.warn { background: var(--warn-bg); color: var(--warn); } .alert.bad { background: var(--bad-bg); color: var(--bad); } .alert.ok { background: var(--ok-bg); color: var(--ok); }
.alert svg { flex: none; margin-top: 1px; }

.seg { display: flex; margin: 0 0 18px; border-bottom: 1px solid var(--line); }
.seg button { flex: 1; height: 44px; border: 0; border-bottom: 3px solid transparent; background: transparent; color: var(--muted); font-size: 15px; font-weight: 600; }
.seg button.on { color: var(--ink); border-bottom-color: var(--blue); }

.card.list { padding: 0 2px; border: 0; border-radius: 0; background: none; }
.row { display: flex; align-items: center; gap: 14px; padding: 14px 0; border-bottom: 1px solid var(--line); }
.row:last-child { border-bottom: 0; }
.row .ic { display: grid; place-items: center; width: 44px; height: 44px; flex: none; border-radius: 50%; background: var(--blue-100); color: var(--blue-700); }
.row .ic.ok { background: var(--ok-bg); color: var(--ok); } .row .ic.bad { background: var(--bad-bg); color: var(--bad); }
.row .tx { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; font-size: 15px; font-weight: 600; }
.row .tx small { font-size: 13px; font-weight: 400; color: var(--muted); }
.row .go { color: #9aa6b8; }
.avatar { display: grid; place-items: center; width: 52px; height: 52px; flex: none; border-radius: 50%; background: var(--blue-700); color: #fff; font-weight: 700; font-size: 18px; }
.empty { padding: 22px 8px; text-align: center; color: var(--muted); font-size: 14px; }
.skel { border-radius: 16px; background: #eef1f5; animation: sk 1.2s ease-in-out infinite alternate; }
@keyframes sk { to { opacity: .5; } }
</style>
