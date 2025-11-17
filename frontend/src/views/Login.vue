<template>
  <div class="login-container">
    <!-- Left Side - Brand Section -->
    <div class="brand-section">
      <div class="logo">
        <span class="logo-icon">⚡</span>
        <span>Attendance System</span>
      </div>

      <div class="brand-content">
        <h2 class="brand-title">
          Manage Your Team <span class="highlight">#Efficiently</span>
        </h2>
        <p class="brand-description">
          Track attendance, manage leaves, and monitor employee time with our comprehensive attendance management system.
        </p>
        <p class="brand-footer">
          Trusted by organizations worldwide | Secure & Reliable
        </p>
      </div>
    </div>

    <!-- Right Side - Sign In Form -->
    <div class="form-section">
      <h1>Sign in</h1>

      <div v-if="errorMessage" class="error-message">
        {{ errorMessage }}
      </div>

      <form @submit.prevent="handleLogin">
        <div class="form-group">
          <label for="email">
            Email <span class="required">*</span>
          </label>
          <input 
            type="email" 
            id="email" 
            v-model="loginForm.email" 
            required 
            autofocus
            placeholder="Enter your email"
          >
        </div>

        <div class="form-group">
          <div class="form-group-header">
            <label for="password">
              Password <span class="required">*</span>
            </label>
            <a href="#" class="forgot-password" @click.prevent="handleForgotPassword">
              Forgot password?
            </a>
          </div>
          <div class="password-wrapper">
            <input 
              :type="showPassword ? 'text' : 'password'" 
              id="password" 
              v-model="loginForm.password" 
              required
              placeholder="Enter your password"
            >
            <button type="button" class="toggle-password" @click="togglePassword">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path v-if="!showPassword" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle v-if="!showPassword" cx="12" cy="12" r="3"></circle>
                <path v-if="showPassword" d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                <line v-if="showPassword" x1="1" y1="1" x2="23" y2="23"></line>
              </svg>
            </button>
          </div>
        </div>

        <div class="form-group remember-me">
          <label>
            <input type="checkbox" v-model="loginForm.remember">
            <span>Remember me</span>
          </label>
        </div>

        <button type="submit" class="sign-in-button" :disabled="loading">
          {{ loading ? 'Signing in...' : 'Sign in' }}
        </button>
      </form>

      <div class="signup-link">
        Don't have an account? <a href="#" @click.prevent="handleSignup">Contact Administrator</a>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { login, setAuthToken } from '../services/authService'
import '../assets/login.css'

const router = useRouter()

const loginForm = ref({
  email: '',
  password: '',
  remember: false
})

const showPassword = ref(false)
const loading = ref(false)
const errorMessage = ref('')

const togglePassword = () => {
  showPassword.value = !showPassword.value
}

const handleLogin = async () => {
  errorMessage.value = ''
  loading.value = true

  try {
    const response = await login(
      loginForm.value.email,
      loginForm.value.password,
      loginForm.value.remember
    )

    if (response.success) {
      // Store user data and token
      localStorage.setItem('token', response.token)
      localStorage.setItem('user', JSON.stringify(response.user))
      
      // Set token in axios headers
      setAuthToken(response.token)
      
      // Redirect to dashboard
      router.push('/')
    } else {
      errorMessage.value = response.message || 'Invalid credentials'
    }
  } catch (error) {
    console.error('Login error:', error)
    errorMessage.value = error.message || 'An error occurred during login. Please try again.'
  } finally {
    loading.value = false
  }
}

const handleForgotPassword = () => {
  alert('Forgot password functionality will be implemented')
}

const handleSignup = () => {
  alert('Please contact your system administrator to create an account')
}
</script>
