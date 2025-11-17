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
        <h1 class="page-title">Dashboard</h1>

        <!-- Stats Cards -->
        <div class="stats-grid">
          <div class="stat-card blue">
            <div class="stat-icon">
              <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ stats.total_employees }}</div>
              <div class="stat-label">Total Employees</div>
            </div>
          </div>

          <div class="stat-card green">
            <div class="stat-icon">
              <i class="bi bi-check-circle-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ stats.present_today }}</div>
              <div class="stat-label">Present Today</div>
            </div>
          </div>

          <div class="stat-card orange">
            <div class="stat-icon">
              <i class="bi bi-calendar-x-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ stats.on_leave }}</div>
              <div class="stat-label">On Leave</div>
            </div>
          </div>

          <div class="stat-card red">
            <div class="stat-icon">
              <i class="bi bi-x-circle-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ stats.absent }}</div>
              <div class="stat-label">Absent</div>
            </div>
          </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">

          <!-- Employee Table -->
          <div class="card large">
            <div class="card-header">
              <h3>Today's Attendance</h3>
              <button class="btn-outline" @click="refreshData">Refresh</button>
            </div>
            <div class="card-body">
              <div v-if="loading" class="loading-message">Loading...</div>
              <div v-else-if="attendanceList.length === 0 && onLeaveList.length === 0 && absentList.length === 0" class="empty-message">
                No attendance records for today
              </div>
              <table v-else class="data-table">
                <thead>
                  <tr>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="record in attendanceList" :key="record.id">
                    <td>
                      <div class="employee-cell">
                        <div class="emp-avatar">{{ getInitials(record.user) }}</div>
                        <span>{{ getUserFullName(record.user) }}</span>
                      </div>
                    </td>
                    <td>{{ record.user?.department || 'N/A' }}</td>
                    <td>{{ formatTime(record.time_in) }}</td>
                    <td>{{ record.time_out ? formatTime(record.time_out) : '-' }}</td>
                    <td><span class="status-badge success">Present</span></td>
                  </tr>
                  <tr v-for="leave in onLeaveList" :key="'leave-' + leave.id">
                    <td>
                      <div class="employee-cell">
                        <div class="emp-avatar">{{ getInitials(leave.user) }}</div>
                        <span>{{ getUserFullName(leave.user) }}</span>
                      </div>
                    </td>
                    <td>{{ leave.user?.department || 'N/A' }}</td>
                    <td>-</td>
                    <td>-</td>
                    <td><span class="status-badge warning">On Leave</span></td>
                  </tr>
                  <tr v-for="absent in absentList" :key="'absent-' + absent.user_id">
                    <td>
                      <div class="employee-cell">
                        <div class="emp-avatar">{{ getInitials(absent.user) }}</div>
                        <span>{{ getUserFullName(absent.user) }}</span>
                      </div>
                    </td>
                    <td>{{ absent.user?.department || 'N/A' }}</td>
                    <td>-</td>
                    <td>-</td>
                    <td><span class="status-badge danger">Absent</span></td>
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
import { ref, onMounted } from 'vue'
import axios from 'axios'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'

const sidebarOpen = ref(false)
const loading = ref(true)

const stats = ref({
  total_employees: 0,
  present_today: 0,
  on_leave: 0,
  absent: 0
})

const attendanceList = ref([])
const onLeaveList = ref([])
const absentList = ref([])

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const fetchDashboardStats = async () => {
  try {
    const response = await axios.get('/api/attendance/dashboard-stats')
    if (response.data.success) {
      stats.value = response.data.stats
    }
  } catch (error) {
    console.error('Error fetching dashboard stats:', error)
  }
}

const fetchTodayAttendance = async () => {
  try {
    const response = await axios.get('/api/attendance/today-attendance')
    if (response.data.success) {
      attendanceList.value = response.data.attendance || []
      onLeaveList.value = response.data.on_leave || []
      absentList.value = response.data.absent || []
    }
  } catch (error) {
    console.error('Error fetching attendance:', error)
  } finally {
    loading.value = false
  }
}

const refreshData = async () => {
  loading.value = true
  await Promise.all([fetchDashboardStats(), fetchTodayAttendance()])
}

const getUserFullName = (user) => {
  if (!user) return 'Unknown'
  return `${user.first_name || ''} ${user.last_name || ''}`.trim() || user.name || 'Unknown'
}

const getInitials = (user) => {
  if (!user) return '?'
  const firstName = user.first_name || ''
  const lastName = user.last_name || ''
  return `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase() || '??'
}

const formatTime = (time) => {
  if (!time) return '-'
  // Convert 24-hour format to 12-hour format with AM/PM
  const [hours, minutes] = time.split(':')
  const hour = parseInt(hours)
  const ampm = hour >= 12 ? 'PM' : 'AM'
  const hour12 = hour % 12 || 12
  return `${hour12}:${minutes} ${ampm}`
}

onMounted(() => {
  refreshData()
})
</script>
