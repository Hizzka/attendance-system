<template>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <Sidebar :isOpen="sidebarOpen" />

    <!-- Main Content -->
    <div class="main-content">
      <!-- Top Bar -->
      <HeaderBar currentPage="Dashboard" @toggle-sidebar="toggleSidebar" />

      <!-- Dashboard Content -->
      <div class="content-area">
        <h1 class="page-title">Welcome, {{ userName }}!</h1>

        <!-- Quick Actions -->
        <div class="quick-actions">
          <div class="action-card time-status">
            <div class="action-header">
              <i class="bi bi-clock-history"></i>
              <h3>Today's Attendance</h3>
            </div>
            <div class="clock-display">
              <div class="current-time">{{ currentTime }}</div>
              <div class="current-date">{{ currentDate }}</div>
            </div>
            <div class="attendance-status">
              <div v-if="todayAttendance?.time_in" class="status-item">
                <span class="label">Clocked In:</span>
                <span class="value">{{ formatTime(todayAttendance.time_in) }}</span>
              </div>
              <div v-else class="status-item no-record">
                <span class="label">Status:</span>
                <span class="value">Not Clocked In</span>
              </div>
              <div v-if="todayAttendance?.time_out" class="status-item">
                <span class="label">Clocked Out:</span>
                <span class="value">{{ formatTime(todayAttendance.time_out) }}</span>
              </div>
              <div v-else-if="todayAttendance?.time_in" class="status-item no-record">
                <span class="label">Status:</span>
                <span class="value text-success">Currently Working</span>
              </div>
            </div>
            <router-link to="/time-clock" class="btn-time-clock">
              <i class="bi bi-clock"></i>
              Go to Time Clock
            </router-link>
          </div>

          <div class="action-card leave-status">
            <div class="action-header">
              <i class="bi bi-calendar-check"></i>
              <h3>Leave Status</h3>
            </div>
            <div class="leave-info">
              <div class="leave-stat">
                <div class="stat-number">{{ leaveStats.pending }}</div>
                <div class="stat-label">Pending Requests</div>
              </div>
              <div class="leave-stat">
                <div class="stat-number">{{ leaveStats.approved }}</div>
                <div class="stat-label">Approved Leaves</div>
              </div>
              <div class="leave-stat">
                <div class="stat-number">{{ leaveStats.used }}</div>
                <div class="stat-label">Days Used</div>
              </div>
            </div>
            <router-link to="/calendar" class="btn-file-leave">
              <i class="bi bi-plus-circle"></i>
              File Leave Request
            </router-link>
          </div>
        </div>

        <!-- Recent Attendance -->
        <div class="card">
          <div class="card-header">
            <h3>Recent Attendance</h3>
            <router-link to="/timesheet" class="btn-outline">View All</router-link>
          </div>
          <div class="card-body">
            <div v-if="loading" class="loading-message">Loading...</div>
            <div v-else-if="recentAttendance.length === 0" class="empty-message">
              No attendance records yet
            </div>
            <table v-else class="data-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Check In</th>
                  <th>Check Out</th>
                  <th>Hours</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="record in recentAttendance" :key="record.id || record.date">
                  <td>{{ formatDate(record.date) }}</td>
                  <td>{{ formatTime(record.time_in) || '-' }}</td>
                  <td>{{ record.time_out ? formatTime(record.time_out) : '-' }}</td>
                  <td>{{ calculateHours(record.time_in, record.time_out) }}</td>
                  <td>
                    <span class="status-badge" :class="getStatusClass(record)">
                      {{ getStatusLabel(record) }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import axios from 'axios'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import { getStoredUser } from '../services/authService'

const sidebarOpen = ref(false)
const loading = ref(true)
const currentUser = getStoredUser()
const currentTime = ref('')
const currentDate = ref('')
const todayAttendance = ref(null)
const recentAttendance = ref([])
const leaveStats = ref({
  pending: 0,
  approved: 0,
  used: 0
})

let timeInterval = null

const userName = computed(() => {
  if (!currentUser) return 'User'
  return currentUser.first_name || currentUser.name || 'User'
})

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const updateTime = () => {
  const now = new Date()
  currentTime.value = now.toLocaleTimeString('en-US', { 
    hour: '2-digit', 
    minute: '2-digit',
    second: '2-digit',
    hour12: true 
  })
  currentDate.value = now.toLocaleDateString('en-US', { 
    weekday: 'long', 
    year: 'numeric', 
    month: 'long', 
    day: 'numeric' 
  })
}

const fetchTodayAttendance = async () => {
  try {
    const response = await axios.get('/api/attendance/today', {
      params: { user_id: currentUser.id }
    })
    if (response.data.success) {
      todayAttendance.value = response.data.attendance
    }
  } catch (error) {
    console.error('Error fetching today attendance:', error)
  }
}

const fetchRecentAttendance = async () => {
  try {
    const response = await axios.get('/api/attendance/history', {
      params: { user_id: currentUser.id }
    })
    if (response.data.success) {
      recentAttendance.value = response.data.attendance || []
    }
  } catch (error) {
    console.error('Error fetching attendance history:', error)
  } finally {
    loading.value = false
  }
}

const fetchLeaveStats = async () => {
  try {
    const response = await axios.get('/api/leaves', {
      params: { user_id: currentUser.id }
    })
    if (response.data.success) {
      const leaves = response.data.leaves || []
      leaveStats.value = {
        pending: leaves.filter(l => l.status === 'pending').length,
        approved: leaves.filter(l => l.status === 'approved').length,
        used: leaves.filter(l => l.status === 'approved').reduce((sum, l) => sum + (l.days_count || 0), 0)
      }
    }
  } catch (error) {
    console.error('Error fetching leave stats:', error)
  }
}

const formatTime = (time) => {
  if (!time) return '-'
  const [hours, minutes] = time.split(':')
  const hour = parseInt(hours)
  const ampm = hour >= 12 ? 'PM' : 'AM'
  const hour12 = hour % 12 || 12
  return `${hour12}:${minutes} ${ampm}`
}

const formatDate = (date) => {
  if (!date) return '-'
  const d = new Date(date)
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

const calculateHours = (timeIn, timeOut) => {
  if (!timeIn || !timeOut) return '-'
  
  const [inHours, inMinutes] = timeIn.split(':').map(Number)
  const [outHours, outMinutes] = timeOut.split(':').map(Number)
  
  const inTotalMinutes = inHours * 60 + inMinutes
  const outTotalMinutes = outHours * 60 + outMinutes
  
  const diffMinutes = outTotalMinutes - inTotalMinutes
  const hours = Math.floor(diffMinutes / 60)
  const minutes = diffMinutes % 60
  
  return `${hours}h ${minutes}m`
}

const getStatusLabel = (record) => {
  if (record.is_leave || record.leave) {
    return 'On Leave'
  }
  if (record.is_absent) {
    return 'Absent'
  }
  if (!record.time_in) {
    return 'Absent'
  }
  if (record.time_out) {
    return 'Present'
  }
  return 'In Progress'
}

const getStatusClass = (record) => {
  if (record.is_leave || record.leave) {
    return 'status-leave'
  }
  if (record.is_absent) {
    return 'status-absent'
  }
  if (!record.time_in) {
    return 'status-absent'
  }
  if (record.time_out) {
    return 'status-present'
  }
  return 'status-progress'
}

onMounted(() => {
  updateTime()
  timeInterval = setInterval(updateTime, 1000)
  
  fetchTodayAttendance()
  fetchRecentAttendance()
  fetchLeaveStats()
})

onUnmounted(() => {
  if (timeInterval) {
    clearInterval(timeInterval)
  }
})
</script>

<style scoped>
.quick-actions {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 24px;
  margin-bottom: 32px;
}

.action-card {
  background: white;
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.action-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
}

.action-header i {
  font-size: 24px;
  color: #1e40af;
}

.action-header h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
}

.clock-display {
  text-align: center;
  padding: 20px 0;
  border-bottom: 1px solid #e5e7eb;
  margin-bottom: 20px;
}

.current-time {
  font-size: 48px;
  font-weight: 700;
  color: #1e40af;
  margin-bottom: 8px;
}

.current-date {
  font-size: 16px;
  color: #6b7280;
}

.attendance-status {
  margin-bottom: 20px;
}

.status-item {
  display: flex;
  justify-content: space-between;
  padding: 12px 0;
  border-bottom: 1px solid #f3f4f6;
}

.status-item:last-child {
  border-bottom: none;
}

.status-item.no-record {
  justify-content: center;
  text-align: center;
  flex-direction: column;
  gap: 4px;
}

.status-item .label {
  color: #6b7280;
  font-weight: 500;
}

.status-item .value {
  color: #1f2937;
  font-weight: 600;
}

.status-item .value.text-success {
  color: #16a34a;
}

.btn-time-clock {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px 20px;
  background: #1e40af;
  color: white;
  text-decoration: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-time-clock:hover {
  background: #1e3a8a;
  transform: translateY(-2px);
}

.leave-info {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  margin-bottom: 24px;
  padding: 20px 0;
}

.leave-stat {
  text-align: center;
}

.stat-number {
  font-size: 36px;
  font-weight: 700;
  color: #1e40af;
  margin-bottom: 8px;
}

.stat-label {
  font-size: 13px;
  color: #6b7280;
}

.btn-file-leave {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 14px 20px;
  background: #1e40af;
  color: white;
  text-decoration: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-file-leave:hover {
  background: #1e3a8a;
  transform: translateY(-2px);
}

@media (max-width: 768px) {
  .quick-actions {
    grid-template-columns: 1fr;
  }

  .leave-info {
    grid-template-columns: 1fr;
  }

  .current-time {
    font-size: 36px;
  }
}
</style>
