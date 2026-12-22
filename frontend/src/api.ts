const TOKEN_KEY = 'gym_token'

export const getToken = (): string | null => localStorage.getItem(TOKEN_KEY)

export function setToken(token: string | null) {
  if (token) localStorage.setItem(TOKEN_KEY, token)
  else localStorage.removeItem(TOKEN_KEY)
}

export class ApiError extends Error {
  status: number
  data: Record<string, unknown>
  constructor(message: string, status: number, data: Record<string, unknown> = {}) {
    super(message)
    this.status = status
    this.data = data
  }
}

type Options = { method?: string; body?: unknown }

// Gọi API Laravel (đi qua proxy /api của Vite)
export async function api<T = any>(path: string, options: Options = {}): Promise<T> {
  const token = getToken()
  let res: Response
  try {
    res = await fetch('/api' + path, {
      method: options.method ?? 'GET',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: options.body ? JSON.stringify(options.body) : undefined,
    })
  } catch {
    throw new ApiError('Không kết nối được máy chủ. Hãy kiểm tra "php artisan serve" đã chạy chưa.', 0)
  }

  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    let message: string = data.message ?? 'Có lỗi xảy ra'
    if (data.errors && typeof data.errors === 'object') {
      const first = Object.values(data.errors as Record<string, string[]>)[0]
      if (first && first[0]) message = first[0]
    }
    throw new ApiError(message, res.status, data)
  }
  return data as T
}
