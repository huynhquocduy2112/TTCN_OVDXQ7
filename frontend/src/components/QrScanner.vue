<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import jsQR from 'jsqr'

const emit = defineEmits<{ scan: [code: string] }>()
const video = ref<HTMLVideoElement | null>(null)
const error = ref('')
const ready = ref(false)
let stream: MediaStream | null = null
let raf = 0
let done = false
const canvas = document.createElement('canvas')

function stop() {
  cancelAnimationFrame(raf)
  stream?.getTracks().forEach((t) => t.stop())
  stream = null
}

function tick() {
  const v = video.value
  if (!v || done) return
  if (v.readyState === v.HAVE_ENOUGH_DATA && v.videoWidth > 0) {
    // chỉ quét vùng giữa khung hình cho nhanh
    const size = Math.min(v.videoWidth, v.videoHeight)
    const sx = (v.videoWidth - size) / 2
    const sy = (v.videoHeight - size) / 2
    canvas.width = canvas.height = Math.min(size, 480)
    const ctx = canvas.getContext('2d', { willReadFrequently: true })!
    ctx.drawImage(v, sx, sy, size, size, 0, 0, canvas.width, canvas.height)
    const img = ctx.getImageData(0, 0, canvas.width, canvas.height)
    const res = jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' })
    if (res && res.data) {
      done = true
      stop()
      emit('scan', res.data.trim())
      return
    }
  }
  raf = requestAnimationFrame(tick)
}

async function start() {
  error.value = ''
  ready.value = false
  stop()
  if (!navigator.mediaDevices?.getUserMedia) {
    error.value = 'Trình duyệt không hỗ trợ camera. Hãy mở bằng localhost hoặc HTTPS.'
    return
  }
  try {
    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
    if (!video.value) { stop(); return }
    video.value.srcObject = stream
    await video.value.play()
    ready.value = true
    raf = requestAnimationFrame(tick)
  } catch (e) {
    const name = e instanceof DOMException ? e.name : ''
    error.value = name === 'NotAllowedError' ? 'Camera đang bị chặn. Bấm Bật camera và chọn Cho phép. Nếu đang xem trong khung xem trước của VS Code, hãy mở trang này bằng Chrome hoặc Safari.'
      : name === 'NotFoundError' ? 'Không tìm thấy camera trên thiết bị.' : 'Không mở được camera.'
  }
}
onMounted(start)
onBeforeUnmount(() => { done = true; stop() })
</script>

<template>
  <div class="scan">
    <video ref="video" playsinline muted></video>
    <div v-if="ready" class="frame"><i class="c a"></i><i class="c b"></i><i class="c c2"></i><i class="c d"></i><u></u></div>
    <div v-if="error" class="err"><p>{{ error }}</p><button class="btn primary sm" type="button" @click="start">Bật camera</button></div>
    <p v-else-if="!ready" class="err">Đang mở camera...</p>
  </div>
</template>

<style scoped>
.scan { position: relative; width: 100%; aspect-ratio: 1; overflow: hidden; border-radius: 22px; background: #0f1c2e; }
video { width: 100%; height: 100%; object-fit: cover; }
.frame { position: absolute; inset: 18%; }
.c { position: absolute; width: 28px; height: 28px; border: 4px solid #5fe0a1; }
.a { top: 0; left: 0; border-right: 0; border-bottom: 0; border-radius: 10px 0 0 0; } .b { top: 0; right: 0; border-left: 0; border-bottom: 0; border-radius: 0 10px 0 0; }
.c2 { bottom: 0; left: 0; border-right: 0; border-top: 0; border-radius: 0 0 0 10px; } .d { bottom: 0; right: 0; border-left: 0; border-top: 0; border-radius: 0 0 10px 0; }
u { position: absolute; left: 6%; right: 6%; height: 2px; background: #5fe0a1; box-shadow: 0 0 12px #5fe0a1; animation: sweep 1.8s ease-in-out infinite alternate; }
@keyframes sweep { from { top: 8%; } to { top: 92%; } }
.err { position: absolute; inset: 0; display: flex; flex-direction: column; gap: 14px; align-items: center; justify-content: center; margin: 0; padding: 24px; text-align: center; color: #fff; font-size: 14px; line-height: 1.5; }
.err p { margin: 0; }
</style>
