<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import '../styles/login.tokens.css'
import '../styles/login.css'

interface SessionUser {
  name: string
  email: string
}

const emit = defineEmits<{ 'session-change': [token: string | null] }>()

const email = ref('')
const password = ref('')
const user = ref<SessionUser | null>(null)
const token = ref('')
const busy = ref(true)
const error = ref('')

async function loadToken() {
  const response = await fetch('/api/v1/auth/csrf', {
    headers: { Accept: 'application/json' },
  })
  if (!response.ok) throw new Error('Não foi possível iniciar a sessão.')
  const data: { token: string } = await response.json()
  token.value = data.token
}

async function initialize() {
  busy.value = true
  error.value = ''
  try {
    await loadToken()
    const response = await fetch('/api/v1/auth/user', {
      headers: { Accept: 'application/json' },
    })
    if (response.ok) user.value = await response.json()
    else if (response.status !== 401)
      throw new Error('Não foi possível verificar a sessão.')
  } catch (cause) {
    error.value =
      cause instanceof Error ? cause.message : 'Erro ao verificar a sessão.'
  } finally {
    busy.value = false
  }
}

async function login() {
  busy.value = true
  error.value = ''
  try {
    const response = await fetch('/api/v1/auth/login', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token.value,
      },
      body: JSON.stringify({ email: email.value, password: password.value }),
    })
    if (response.status === 422)
      throw new Error(
        'Não foi possível entrar. Verifique o e-mail e a senha ou entre em contato com o administrador.',
      )
    if (response.status === 429)
      throw new Error('Muitas tentativas. Aguarde antes de tentar novamente.')
    if (!response.ok)
      throw new Error(
        'Não foi possível entrar. Atualize a página e tente novamente.',
      )
    const authenticated: SessionUser & { csrf_token: string } =
      await response.json()
    token.value = authenticated.csrf_token
    user.value = authenticated
    password.value = ''
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Erro ao entrar.'
  } finally {
    busy.value = false
  }
}

async function logout() {
  busy.value = true
  error.value = ''
  try {
    const response = await fetch('/api/v1/auth/logout', {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token.value },
    })
    if (!response.ok)
      throw new Error(
        'Não foi possível sair. Atualize a página e tente novamente.',
      )
    user.value = null
    await loadToken()
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Erro ao sair.'
  } finally {
    busy.value = false
  }
}

watch([user, token], () =>
  emit('session-change', user.value ? token.value : null),
)

onMounted(initialize)
</script>

<template>
  <section
    class="login"
    :class="{ 'login-authenticated': user }"
    :aria-labelledby="user ? undefined : 'login-title'"
    :aria-label="user ? 'Sessão do usuário' : undefined"
  >
    <template v-if="user">
      <div class="login-session">
        <div>
          <div class="login-brand">Micro Diagnosis</div>
        </div>
        <div class="login-session-actions">
          <slot name="authenticated-actions" />
          <button
            class="login-session-logout"
            type="button"
            aria-label="Sair"
            title="Sair"
            :disabled="busy"
            @click="logout"
          >
            <svg aria-hidden="true" viewBox="0 0 24 24">
              <path
                d="M10 5H5v14h5m4-3 4-4-4-4m4 4H9"
                fill="none"
                stroke="currentColor"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
              />
            </svg>
          </button>
        </div>
      </div>
    </template>
    <template v-else>
      <div class="login-brand">Micro Diagnosis</div>
      <h1 id="login-title">Bem-vindo</h1>

      <form class="login-form" @submit.prevent="login">
        <div class="login-field">
          <label for="email">E-mail</label>
          <input id="email" v-model="email" name="email" type="email" autocomplete="username" placeholder="voce@exemplo.com" required />
        </div>

        <div class="login-field">
          <label for="password">Senha</label>
          <input id="password" v-model="password" name="password" type="password" autocomplete="current-password" required />
        </div>

        <button type="submit" :disabled="busy || !token">Entrar</button>
      </form>
    </template>
    <p v-if="error" class="login-notice" role="alert">{{ error }}</p>
  </section>
</template>
