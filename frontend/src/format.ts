// '2026-02-20' -> '20/02/26'
export function fmtDate(iso?: string | null): string {
  if (!iso) return '—'
  const [y, m, d] = iso.slice(0, 10).split('-')
  return `${d}/${m}/${(y ?? '').slice(2)}`
}

export function fmtDateTime(iso?: string | null): string {
  if (!iso) return '—'
  const dt = new Date(iso)
  const p = (n: number) => String(n).padStart(2, '0')
  return `${p(dt.getDate())}/${p(dt.getMonth() + 1)}/${String(dt.getFullYear()).slice(2)} · ${p(dt.getHours())}:${p(dt.getMinutes())}`
}

export const vnd = (n: number): string => n.toLocaleString('vi-VN') + 'đ'

export const statusLabel = (s: string): string =>
  ({ active: 'Đang hoạt động', frozen: 'Đang bảo lưu', pending: 'Chờ thanh toán', queued: 'Sắp bắt đầu', expired: 'Đã hết hạn', cancelled: 'Đã hủy' } as Record<string, string>)[s] ?? s
