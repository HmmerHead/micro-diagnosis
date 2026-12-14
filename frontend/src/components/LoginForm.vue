<template>
  <section class="login" aria-labelledby="login-title">
    <div class="login-brand">Micro Diagnosis</div>
    <h1 id="login-title">Bem-vindo</h1>
    <p class="login-intro">Entre com seus dados para acessar sua conta.</p>

    <form class="login-form" @submit.prevent>
      <div class="login-field">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" placeholder="voce@exemplo.com" />
      </div>

      <div class="login-field">
        <label for="password">Senha</label>
        <input id="password" name="password" type="password" autocomplete="current-password" />
      </div>

      <button type="submit" disabled aria-describedby="login-availability">Entrar</button>
      <p id="login-availability" class="login-notice">O acesso ainda não está disponível.</p>
    </form>
  </section>
</template>

<style src="../styles/login.tokens.css"></style>
<style src="../styles/login.css"></style>
