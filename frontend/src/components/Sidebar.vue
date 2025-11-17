<template>
  <aside class="sidebar" :class="{ show: isOpen }">
    <div class="sidebar-header">
      <h2>Attendance System</h2>
    </div>
    
    <nav class="sidebar-nav">
      <router-link :to="dashboardRoute" class="nav-item">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
      </router-link>
      <router-link to="/profile" class="nav-item">
        <i class="bi bi-person-circle"></i>
        <span>My Profile</span>
      </router-link>
      <router-link v-if="userRole === 'admin'" to="/employees" class="nav-item">
        <i class="bi bi-people"></i>
        <span>Employees</span>
      </router-link>
      <router-link to="/time-clock" class="nav-item">
        <i class="bi bi-clock-history"></i>
        <span>Time Clock</span>
      </router-link>
      <router-link to="/timesheet" class="nav-item">
        <i class="bi bi-journal-text"></i>
        <span>Timesheet</span>
      </router-link>
      <router-link to="/calendar" class="nav-item">
        <i class="bi bi-calendar3"></i>
        <span>Calendar</span>
      </router-link>
      <router-link to="/manage-requests" class="nav-item">
        <i class="bi bi-clipboard-check"></i>
        <span>Leave Requests</span>
      </router-link>
    </nav>

    <div class="sidebar-footer">
      <div class="user-profile">
        <div class="user-avatar">{{ userInitials }}</div>
        <div class="user-info">
          <div class="user-name">{{ userName }}</div>
          <div class="user-role">{{ userPosition }}</div>
        </div>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { ref, computed } from 'vue'
import { getStoredUser } from '../services/authService'

defineProps({
  isOpen: {
    type: Boolean,
    default: false
  }
})

const currentUser = getStoredUser()
const userRole = computed(() => currentUser?.role || 'employee')

const dashboardRoute = computed(() => {
  return currentUser?.role === 'admin' ? '/' : '/employee-dashboard'
})

const userName = computed(() => {
  if (!currentUser) return 'Guest'
  return `${currentUser.first_name} ${currentUser.last_name}`
})

const userPosition = computed(() => {
  if (!currentUser) return ''
  return currentUser.position || currentUser.role
})

const userInitials = computed(() => {
  if (!currentUser) return 'G'
  const firstInitial = currentUser.first_name?.[0] || ''
  const lastInitial = currentUser.last_name?.[0] || ''
  return `${firstInitial}${lastInitial}`.toUpperCase()
})

const isAddDataOpen = ref(false)

const toggleAddData = () => {
  isAddDataOpen.value = !isAddDataOpen.value
}
</script>

<style scoped>
.nav-item-wrapper {
  position: relative;
}

.nav-item {
  position: relative;
}

.submenu-toggle {
  position: absolute;
  right: 15px;
  top: 50%;
  transform: translateY(-50%);
  transition: transform 0.3s ease;
  font-size: 12px;
}

.submenu-toggle.open {
  transform: translateY(-50%) rotate(180deg);
}

.submenu {
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.3s ease;
  background-color: rgba(0, 0, 0, 0.1);
}

.submenu.show {
  max-height: 200px;
}

.submenu-item {
  display: flex;
  align-items: center;
  padding: 12px 20px 12px 50px;
  color: rgba(255, 255, 255, 0.8);
  text-decoration: none;
  transition: all 0.3s ease;
  font-size: 14px;
}

.submenu-item:hover {
  background-color: rgba(255, 255, 255, 0.1);
  color: white;
}

.submenu-item.router-link-active {
  background-color: rgba(255, 255, 255, 0.15);
  color: white;
  border-left: 3px solid #4CAF50;
}

.submenu-item i {
  font-size: 8px;
  margin-right: 12px;
  opacity: 0.6;
}
</style>
