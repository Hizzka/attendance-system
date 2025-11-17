<template>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <Sidebar :isOpen="sidebarOpen" />

    <!-- Main Content -->
    <div class="main-content">
      <!-- Top Bar -->
      <HeaderBar currentPage="Time Clock" @toggle-sidebar="toggleSidebar" />

      <!-- Time Clock Content -->
      <div class="content-area">
        <h1 class="page-title">Time Clock</h1>

        <div class="time-clock-container">
          <div class="current-time">
            <h1>{{ currentTime }}</h1>
            <p class="current-date">{{ currentDate }}</p>
          </div>

          <div class="status-card" v-if="todayAttendance">
            <div class="status-info">
              <div class="status-item">
                <label>Time In:</label>
                <span class="time-value">{{ formatTime(todayAttendance.time_in) || 'Not clocked in' }}</span>
              </div>
              <div class="status-item">
                <label>Time Out:</label>
                <span class="time-value">{{ formatTime(todayAttendance.time_out) || 'Not clocked out' }}</span>
              </div>
              <div class="status-item">
                <label>Status:</label>
                <span class="status-badge" :class="statusClass">{{ status }}</span>
              </div>
            </div>
          </div>

          <div class="action-buttons">
            <button 
              @click="timeIn" 
              class="btn btn-time-in"
              :disabled="isTimeInDisabled"
            >
              <i class="bi bi-box-arrow-in-right"></i>
              Time In
            </button>
            <button 
              @click="timeOut" 
              class="btn btn-time-out"
              :disabled="isTimeOutDisabled"
            >
              <i class="bi bi-box-arrow-right"></i>
              Time Out
            </button>
          </div>

          <div v-if="isWeekend" class="message info">
            <i class="bi bi-info-circle"></i>
            Clock in/out is not available on weekends (Saturday & Sunday).
          </div>

          <div v-else-if="hasActiveLeave" class="message info">
            <i class="bi bi-info-circle"></i>
            You have a {{ todayLeave.status }} leave today. Clock in/out is disabled.
          </div>

          <div v-else-if="isPast7PM && !isTimedIn" class="message warning">
            <i class="bi bi-exclamation-triangle"></i>
            It's past 7:00 PM. Clock in is no longer available for today.
          </div>

          <div v-if="message" class="message" :class="messageType">
            {{ message }}
          </div>

          <div class="attendance-history">
            <h3>Recent Attendance</h3>
            <div class="table-responsive">
              <table class="attendance-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Duration</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="record in attendanceHistory" :key="record.id">
                    <td>{{ formatDate(record.date) }}</td>
                    <td>{{ formatTime(record.time_in) || '-' }}</td>
                    <td>{{ formatTime(record.time_out) || '-' }}</td>
                    <td>{{ calculateDuration(record.time_in, record.time_out) }}</td>
                    <td>
                      <span class="status-badge" :class="getStatusClass(record)">
                        {{ getStatusLabel(record) }}
                      </span>
                    </td>
                  </tr>
                  <tr v-if="attendanceHistory.length === 0">
                    <td colspan="5" class="no-data">No attendance records found</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import axios from 'axios'
import { getStoredUser } from '../services/authService'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import '../assets/style.css'

const sidebarOpen = ref(false)
const currentTime = ref('')
const currentDate = ref('')
const todayAttendance = ref(null)
const todayLeave = ref(null)
const attendanceHistory = ref([])
const loading = ref(false)
const message = ref('')
const messageType = ref('success')
let timeInterval = null

// Get logged-in user ID
const currentUser = getStoredUser()
const userId = ref(currentUser?.id || null)

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const isTimedIn = computed(() => todayAttendance.value && todayAttendance.value.time_in)

const isWeekend = computed(() => {
  const now = new Date()
  const dayOfWeek = now.getDay()
  return dayOfWeek === 0 || dayOfWeek === 6 // 0 = Sunday, 6 = Saturday
})

const isPast7PM = computed(() => {
  const now = new Date()
  const currentHour = now.getHours()
  return currentHour >= 19 // 7 PM or later
})

const isTimeInDisabled = computed(() => {
  // Disable if already timed in, loading, has active leave, weekend, OR past 7 PM and not timed in
  return isTimedIn.value || loading.value || hasActiveLeave.value || 
    isWeekend.value || (isPast7PM.value && !isTimedIn.value)
})

const isTimeOutDisabled = computed(() => {
  // Disable if not timed in, loading, has active leave, or weekend
  return !isTimedIn.value || loading.value || hasActiveLeave.value || isWeekend.value
})

const hasActiveLeave = computed(() => {
  if (!todayLeave.value) return false
  return todayLeave.value.status === 'pending' || todayLeave.value.status === 'approved'
})

const status = computed(() => {
  if (!todayAttendance.value || !todayAttendance.value.time_in) return 'Not Clocked In'
  if (todayAttendance.value.time_out) return 'Clocked Out'
  return 'Clocked In'
})

const statusClass = computed(() => {
  if (!todayAttendance.value || !todayAttendance.value.time_in) return 'status-not-in'
  if (todayAttendance.value.time_out) return 'status-out'
  return 'status-in'
})

const updateTime = () => {
  const now = new Date()
  currentTime.value = now.toLocaleTimeString('en-US', { 
    hour: '2-digit', 
    minute: '2-digit', 
    second: '2-digit' 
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
      params: { user_id: userId.value }
    })
    todayAttendance.value = response.data.attendance
  } catch (error) {
    console.error('Error fetching today\'s attendance:', error)
  }
}

const fetchTodayLeave = async () => {
  try {
    const today = new Date()
    const dateStr = today.toISOString().split('T')[0]
    
    const response = await axios.get('/api/leaves', {
      params: {
        user_id: userId.value,
        start_date: dateStr,
        end_date: dateStr
      }
    })
    
    // Check if there's a leave that covers today (not declined)
    const leaves = response.data.leaves || []
    todayLeave.value = leaves.find(leave => {
      const leaveStart = new Date(leave.start_date)
      const leaveEnd = new Date(leave.end_date)
      const todayDate = new Date(dateStr)
      
      leaveStart.setHours(0, 0, 0, 0)
      leaveEnd.setHours(0, 0, 0, 0)
      todayDate.setHours(0, 0, 0, 0)
      
      return todayDate >= leaveStart && todayDate <= leaveEnd && leave.status !== 'declined'
    }) || null
  } catch (error) {
    console.error('Error fetching today\'s leave:', error)
    todayLeave.value = null
  }
}

const fetchAttendanceHistory = async () => {
  try {
    const response = await axios.get('/api/attendance/history', {
      params: { 
        user_id: userId.value,
        limit: 10 
      }
    })
    attendanceHistory.value = response.data.attendance
  } catch (error) {
    console.error('Error fetching attendance history:', error)
  }
}

const timeIn = async () => {
  loading.value = true
  message.value = ''
  try {
    const response = await axios.post('/api/attendance/time-in', {
      user_id: userId.value
    })
    todayAttendance.value = response.data.attendance
    message.value = 'Successfully clocked in!'
    messageType.value = 'success'
    await fetchAttendanceHistory()
  } catch (error) {
    message.value = error.response?.data?.message || 'Failed to clock in'
    messageType.value = 'error'
  } finally {
    loading.value = false
    setTimeout(() => { message.value = '' }, 3000)
  }
}

const timeOut = async () => {
  loading.value = true
  message.value = ''
  try {
    const response = await axios.post('/api/attendance/time-out', {
      user_id: userId.value
    })
    todayAttendance.value = response.data.attendance
    message.value = 'Successfully clocked out!'
    messageType.value = 'success'
    await fetchAttendanceHistory()
  } catch (error) {
    message.value = error.response?.data?.message || 'Failed to clock out'
    messageType.value = 'error'
  } finally {
    loading.value = false
    setTimeout(() => { message.value = '' }, 3000)
  }
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', { 
    month: 'short', 
    day: 'numeric', 
    year: 'numeric' 
  })
}

const formatTime = (time) => {
  if (!time) return null
  
  // Parse time string (HH:mm:ss)
  const [hours, minutes, seconds] = time.split(':').map(Number)
  
  // Convert to 12-hour format
  const period = hours >= 12 ? 'PM' : 'AM'
  const hours12 = hours % 12 || 12
  
  return `${hours12}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')} ${period}`
}

const calculateDuration = (timeIn, timeOut) => {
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
  // Check if user is logged in
  if (!userId.value) {
    window.location.href = '/login'
    return
  }
  
  updateTime()
  timeInterval = setInterval(updateTime, 1000)
  fetchTodayAttendance()
  fetchTodayLeave()
  fetchAttendanceHistory()
})

onUnmounted(() => {
  if (timeInterval) {
    clearInterval(timeInterval)
  }
})
</script>
