<template>
  <header class="top-bar">
    <div class="top-bar-left">
      <button class="menu-toggle" @click="$emit('toggle-sidebar')">
        <i class="bi bi-list"></i>
      </button>
      <div class="breadcrumb">
        <span>Home</span>
        <i class="bi bi-chevron-right"></i>
        <span>{{ currentPage }}</span>
      </div>
    </div>
    <div class="top-bar-right">
      <button class="btn-logout" @click="handleLogout">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
      </button>
    </div>
  </header>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { clearAuth } from '../services/authService'

const router = useRouter()

defineProps({
  currentPage: {
    type: String,
    default: 'Dashboard'
  }
})

defineEmits(['toggle-sidebar'])

const handleLogout = () => {
  clearAuth()
  router.push('/login')
}
</script>

<style scoped>
.btn-logout {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  background: #e74c3c;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.95rem;
  font-weight: 500;
  transition: all 0.3s;
}

.btn-logout:hover {
  background: #c0392b;
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
}

.btn-logout i {
  font-size: 1.1rem;
}
</style>
