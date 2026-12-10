interface User {
  id: number
  name: string
  email: string
  role: string
  profile_photo?: string | null
}

const user = ref<User | null>(null)
const token = ref<string | null>(null)

export const useAuth = () => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase as string

  const isAuthenticated = computed(() => !!token.value)

  const init = () => {
    if (import.meta.client) {
      token.value = localStorage.getItem('token')
    }
  }

  const login = async (email: string, password: string) => {
    const data = await $fetch<{ token: string; user: User }>(`${apiBase}/login`, {
      method: 'POST',
      body: { email, password },
    })
    token.value = data.token
    user.value = data.user
    if (import.meta.client) {
      localStorage.setItem('token', data.token)
    }
    // Switch to the user's preferred language, if they set one
    const preferred = (data.user as any)?.locale
    if (preferred) useI18n().setLocale(preferred)
  }

  const fetchUser = async () => {
    if (!token.value) return
    try {
      user.value = await $fetch<User>(`${apiBase}/user`, {
        headers: { Authorization: `Bearer ${token.value}` },
      })
    } catch (error: any) {
      // Only a rejected token means signed out; a network error or 429 should not log the user out
      if (error?.response?.status === 401) logout()
    }
  }

  const logout = async () => {
    if (token.value) {
      try {
        await $fetch(`${apiBase}/logout`, {
          method: 'POST',
          headers: { Authorization: `Bearer ${token.value}` },
        })
      } catch {}
    }
    token.value = null
    user.value = null
    if (import.meta.client) {
      localStorage.removeItem('token')
    }
  }

  return { user, token, isAuthenticated, init, login, fetchUser, logout }
}
