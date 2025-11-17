<template>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <Sidebar :isOpen="sidebarOpen" />

    <!-- Main Content -->
    <div class="main-content">
      <!-- Top Bar -->
      <HeaderBar currentPage="Timesheet" @toggle-sidebar="toggleSidebar" />

      <!-- Timesheet Content -->
      <div class="content-area">
        <h1 class="page-title">Timesheet</h1>

        <!-- Filters -->
        <div class="filters-card">
          <div v-if="isAdmin" class="filter-group">
            <label>Employee:</label>
            <select v-model="selectedUserId" @change="fetchTimesheet" class="filter-select">
              <option value="">All Employees</option>
              <option v-for="user in users" :key="user.id" :value="user.id">
                {{ user.name }}
              </option>
            </select>
          </div>

          <div class="filter-group">
            <label>Date Range:</label>
            <select v-model="dateRange" @change="fetchTimesheet" class="filter-select">
              <option value="today">Today</option>
              <option value="week">This Week</option>
              <option value="month">This Month</option>
              <option value="custom">Custom Range</option>
            </select>
          </div>

          <div class="filter-group" v-if="dateRange === 'custom'">
            <label>From:</label>
            <input type="date" v-model="customStartDate" @change="fetchTimesheet" class="filter-input">
          </div>

          <div class="filter-group" v-if="dateRange === 'custom'">
            <label>To:</label>
            <input type="date" v-model="customEndDate" @change="fetchTimesheet" class="filter-input">
          </div>

          <div class="filter-group">
            <button @click="exportTimesheet" class="btn-export">
              <i class="bi bi-download"></i>
              Export
            </button>
          </div>
        </div>

        <!-- Summary Cards -->
        <div v-if="isAdmin" class="stats-grid">
          <div class="stat-card blue">
            <div class="stat-icon">
              <i class="bi bi-clock-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ totalHours }}</div>
              <div class="stat-label">Total Hours</div>
            </div>
          </div>

          <div class="stat-card green">
            <div class="stat-icon">
              <i class="bi bi-calendar-check-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ totalDays }}</div>
              <div class="stat-label">Days Worked</div>
            </div>
          </div>

          <div class="stat-card orange">
            <div class="stat-icon">
              <i class="bi bi-hourglass-split"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ averageHours }}</div>
              <div class="stat-label">Avg Hours/Day</div>
            </div>
          </div>

          <div class="stat-card purple">
            <div class="stat-icon">
              <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ totalEmployees }}</div>
              <div class="stat-label">Employees</div>
            </div>
          </div>
        </div>

        <!-- Timesheet Table -->
        <div class="card">
          <div class="card-header">
            <h3>Attendance Records</h3>
            <div class="card-actions">
              <button @click="refreshData" class="btn-refresh" :disabled="loading">
                <i class="bi bi-arrow-clockwise" :class="{ spinning: loading }"></i>
                Refresh
              </button>
            </div>
          </div>
          <div class="card-body">
            <div v-if="loading" class="loading-state">
              <div class="spinner"></div>
              <p>Loading timesheet data...</p>
            </div>

            <div v-else-if="timesheetData.length === 0" class="empty-state">
              <i class="bi bi-inbox"></i>
              <p>No timesheet records found</p>
            </div>

            <div v-else class="table-responsive">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Employee</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Hours Worked</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="record in timesheetData" :key="record.id">
                    <td>
                      <div class="employee-cell">
                        <span>{{ record.user?.name || 'Unknown' }}</span>
                      </div>
                    </td>
                    <td>
                      {{ formatDate(record.date) }}
                    </td>
                    <td>
                      <span v-if="record.leave" class="type-badge leave">
                        <i class="bi bi-calendar-x"></i>
                        {{ formatLeaveType(record.leave.leave_type) }}
                      </span>
                      <span v-else class="type-badge attendance">
                        <i class="bi bi-clock"></i>
                        Attendance
                      </span>
                    </td>
                    <td>
                      <span v-if="record.time_in" class="time-badge">
                        <i class="bi bi-box-arrow-in-right"></i>
                        {{ record.time_in }}
                      </span>
                      <span v-else class="text-muted">-</span>
                    </td>
                    <td>
                      <span v-if="record.time_out" class="time-badge">
                        <i class="bi bi-box-arrow-right"></i>
                        {{ record.time_out }}
                      </span>
                      <span v-else class="text-muted">-</span>
                    </td>
                    <td>
                      <span v-if="record.time_in && record.time_out" class="hours-badge">
                        {{ calculateHours(record.time_in, record.time_out) }}
                      </span>
                      <span v-else-if="record.leave" class="hours-badge leave">
                        <i class="bi bi-calendar-x"></i>
                        On Leave
                      </span>
                      <span v-else class="text-muted">-</span>
                    </td>
                    <td>
                      <span class="status-badge" :class="getStatusClass(record)">
                        {{ getStatus(record) }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <div v-if="timesheetData.length > 0" class="pagination">
              <button 
                @click="previousPage" 
                :disabled="currentPage === 1"
                class="btn-pagination"
              >
                <i class="bi bi-chevron-left"></i>
                Previous
              </button>
              <span class="pagination-info">
                Page {{ currentPage }} of {{ totalPages }}
              </span>
              <button 
                @click="nextPage" 
                :disabled="currentPage === totalPages"
                class="btn-pagination"
              >
                Next
                <i class="bi bi-chevron-right"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import { getStoredUser } from '../services/authService'
import '../assets/style.css'

const currentUser = getStoredUser()
const userId = ref(currentUser?.id || null)
const isAdmin = computed(() => currentUser?.role === 'admin')

const sidebarOpen = ref(false)
const loading = ref(false)
const timesheetData = ref([])
const users = ref([])
const selectedUserId = ref('')
const dateRange = ref('week')
const customStartDate = ref('')
const customEndDate = ref('')
const currentPage = ref(1)
const itemsPerPage = ref(20)

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const totalHours = computed(() => {
  const total = timesheetData.value.reduce((sum, record) => {
    const hours = parseHours(calculateHours(record.time_in, record.time_out))
    return sum + hours
  }, 0)
  return total.toFixed(1) + 'h'
})

const totalDays = computed(() => {
  return timesheetData.value.filter(r => r.time_in && r.time_out).length
})

const averageHours = computed(() => {
  if (totalDays.value === 0) return '0.0h'
  const avg = parseHours(totalHours.value) / totalDays.value
  return avg.toFixed(1) + 'h'
})

const totalEmployees = computed(() => {
  const uniqueUsers = new Set(timesheetData.value.map(r => r.user_id))
  return uniqueUsers.size
})

const totalPages = computed(() => {
  return Math.ceil(timesheetData.value.length / itemsPerPage.value)
})

const paginatedData = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value
  const end = start + itemsPerPage.value
  return timesheetData.value.slice(start, end)
})

const fetchUsers = async () => {
  try {
    const response = await axios.get('/api/users')
    users.value = response.data
  } catch (error) {
    console.error('Error fetching users:', error)
  }
}

const fetchTimesheet = async () => {
  loading.value = true
  try {
    const params = {
      user_id: selectedUserId.value || undefined,
      range: dateRange.value
    }

    // Auto-filter for employees to show only their own records
    if (!isAdmin.value && userId.value) {
      params.user_id = userId.value
    }

    if (dateRange.value === 'custom') {
      params.start_date = customStartDate.value
      params.end_date = customEndDate.value
    }

    // Auto-filter for employees to show only their own records
    if (!isAdmin.value && userId.value) {
      params.user_id = userId.value
    }

    // Fetch attendance records (which now include leave information via leave_id)
    const response = await axios.get('/api/attendance/timesheet', { params })
    timesheetData.value = (response.data.attendance || []).sort((a, b) => {
      const dateA = new Date(a.date)
      const dateB = new Date(b.date)
      return dateB - dateA
    })
    
    currentPage.value = 1
  } catch (error) {
    console.error('Error fetching timesheet:', error)
    timesheetData.value = []
  } finally {
    loading.value = false
  }
}

const refreshData = () => {
  fetchTimesheet()
}

const exportTimesheet = () => {
  // TODO: Implement export functionality (CSV/Excel)
  alert('Export functionality will be implemented')
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', { 
    weekday: 'short',
    month: 'short', 
    day: 'numeric', 
    year: 'numeric' 
  })
}

const formatDateRange = (startDate, endDate) => {
  const start = new Date(startDate)
  const end = new Date(endDate)
  
  if (start.toDateString() === end.toDateString()) {
    return formatDate(startDate)
  }
  
  return `${start.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })} - ${end.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}`
}

const formatLeaveType = (type) => {
  const types = {
    sick: 'Sick Leave',
    vacation: 'Vacation',
    personal: 'Personal',
    emergency: 'Emergency',
    maternity: 'Maternity',
    paternity: 'Paternity',
    other: 'Other'
  }
  return types[type] || type
}

const calculateHours = (timeIn, timeOut) => {
  if (!timeIn || !timeOut) return '-'
  
  const [inHours, inMinutes, inSeconds] = timeIn.split(':').map(Number)
  const [outHours, outMinutes, outSeconds] = timeOut.split(':').map(Number)
  
  const inTotalMinutes = inHours * 60 + inMinutes
  const outTotalMinutes = outHours * 60 + outMinutes
  
  const diffMinutes = outTotalMinutes - inTotalMinutes
  const hours = Math.floor(diffMinutes / 60)
  const minutes = diffMinutes % 60
  
  return `${hours}h ${minutes}m`
}

const parseHours = (hoursStr) => {
  if (!hoursStr || hoursStr === '-') return 0
  const match = hoursStr.match(/(\d+(?:\.\d+)?)h/)
  return match ? parseFloat(match[1]) : 0
}

const getStatus = (record) => {
  if (record.is_leave || record.leave) {
    return 'On Leave'
  }
  if (record.is_absent) {
    return 'Absent'
  }
  if (!record.time_in) return 'Absent'
  if (!record.time_out) return 'Clocked In'
  return 'Complete'
}

const getStatusClass = (record) => {
  if (record.is_leave || record.leave) {
    return 'info'
  }
  if (record.is_absent) {
    return 'danger'
  }
  if (!record.time_in) return 'danger'
  if (!record.time_out) return 'warning'
  return 'success'
}

const previousPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--
  }
}

const nextPage = () => {
  if (currentPage.value < totalPages.value) {
    currentPage.value++
  }
}

onMounted(() => {
  fetchUsers()
  fetchTimesheet()
})
</script>
