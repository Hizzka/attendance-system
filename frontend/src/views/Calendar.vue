<template>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <Sidebar :isOpen="sidebarOpen" />

    <!-- Main Content -->
    <div class="main-content">
      <!-- Top Bar -->
      <HeaderBar currentPage="Calendar" @toggle-sidebar="toggleSidebar" />

      <!-- Calendar Content -->
      <div class="content-area">
        <h1 class="page-title">Calendar</h1>

        <!-- Calendar Controls -->
        <div class="calendar-controls">
          <div class="month-selector">
            <button @click="previousMonth" class="btn-nav">
              <i class="bi bi-chevron-left"></i>
            </button>
            <h2 class="current-month">{{ currentMonthYear }}</h2>
            <button @click="nextMonth" class="btn-nav">
              <i class="bi bi-chevron-right"></i>
            </button>
          </div>

          <div class="calendar-actions">
            <button @click="goToToday" class="btn-today">
              <i class="bi bi-calendar-day"></i>
              Today
            </button>
            <select v-model="selectedView" class="view-select">
              <option value="month">Month View</option>
              <option value="week">Week View</option>
            </select>
          </div>
        </div>

        <!-- Legend -->
        <div class="legend-card">
          <div class="legend-item">
            <span class="legend-dot present"></span>
            <span>Present</span>
          </div>
          <div class="legend-item">
            <span class="legend-dot absent"></span>
            <span>Absent</span>
          </div>
          <div class="legend-item">
            <span class="legend-dot leave-pending"></span>
            <span>Leave Pending</span>
          </div>
          <div class="legend-item">
            <span class="legend-dot leave-approved"></span>
            <span>Leave Approved</span>
          </div>
          <div class="legend-item">
            <span class="legend-dot weekend"></span>
            <span>Weekend</span>
          </div>
        </div>

        <!-- Calendar Grid -->
        <div class="calendar-card">
          <div class="calendar-header">
            <div class="day-name" v-for="day in dayNames" :key="day">{{ day }}</div>
          </div>

          <div class="calendar-body">
            <div 
              v-for="(day, index) in calendarDays" 
              :key="index"
              class="calendar-day"
              :class="{
                'other-month': !day.currentMonth,
                'today': day.isToday,
                'weekend': day.isWeekend,
                'has-attendance': day.attendance
              }"
              @click="selectDay(day)"
            >
              <div class="day-number">{{ day.date.getDate() }}</div>
              
              <div v-if="day.currentMonth" class="day-content">
                <div v-if="day.leave" class="leave-indicator" :class="{
                  'leave-pending': day.leave.status === 'pending',
                  'leave-approved': day.leave.status === 'approved'
                }">
                  <div class="leave-type-text">{{ formatLeaveTypeShort(day.leave.leave_type) }}</div>
                </div>
                
                <div v-else-if="day.attendance" class="attendance-indicator">
                  <div 
                    class="attendance-status" 
                    :class="getAttendanceClass(day.attendance)"
                    :title="`${day.attendance.present || 0} present, ${day.attendance.absent || 0} absent`"
                  >
                    <i class="bi bi-people-fill"></i>
                    <span>{{ day.attendance.present || 0 }}</span>
                  </div>
                </div>

                <div v-if="day.events && day.events.length > 0" class="day-events">
                  <div 
                    v-for="event in day.events.slice(0, 2)" 
                    :key="event.id"
                    class="event-dot"
                    :class="event.type"
                    :title="event.title"
                  ></div>
                  <span v-if="day.events.length > 2" class="more-events">
                    +{{ day.events.length - 2 }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Selected Day Details -->
        <div v-if="selectedDay" class="details-card">
          <div class="details-header">
            <h3>{{ formatDetailDate(selectedDay.date) }}</h3>
            <div class="header-actions">
              <button @click="openLeaveModal" class="btn-file-leave">
                <i class="bi bi-calendar-plus"></i>
                File Leave
              </button>
              <button @click="selectedDay = null" class="btn-close">
                <i class="bi bi-x"></i>
              </button>
            </div>
          </div>

          <div class="details-body">
            <div v-if="loading" class="loading-state">
              <div class="spinner-small"></div>
              <p>Loading details...</p>
            </div>

            <div v-else-if="selectedDayData.length === 0" class="empty-state-small">
              <i class="bi bi-inbox"></i>
              <p>No attendance records for this day</p>
            </div>

            <div v-else class="attendance-list">
              <div 
                v-for="record in selectedDayData" 
                :key="record.id"
                class="attendance-record"
              >
                <div class="record-avatar">{{ getInitials(record.user?.name) }}</div>
                <div class="record-info">
                  <div class="record-name">{{ record.user?.name }}</div>
                  <div class="record-times">
                    <span v-if="record.time_in">
                      <i class="bi bi-box-arrow-in-right"></i>
                      {{ record.time_in }}
                    </span>
                    <span v-if="record.time_out">
                      <i class="bi bi-box-arrow-right"></i>
                      {{ record.time_out }}
                    </span>
                  </div>
                </div>
                <div class="record-status">
                  <span 
                    class="status-badge" 
                    :class="getRecordStatusClass(record)"
                  >
                    {{ getRecordStatus(record) }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Leave Request Modal -->
        <div v-if="showLeaveModal" class="modal-overlay" @click="closeLeaveModal">
          <div class="modal-content" @click.stop>
            <div class="modal-header">
              <h3>File Leave Request</h3>
              <button @click="closeLeaveModal" class="btn-close">
                <i class="bi bi-x"></i>
              </button>
            </div>
            <div class="modal-body">
              <form @submit.prevent="submitLeave">
                <div class="form-group">
                  <label>Leave Type <span class="required">*</span></label>
                  <select v-model="leaveForm.leave_type" required class="form-control">
                    <option value="">Select leave type</option>
                    <option value="sick">Sick Leave</option>
                    <option value="vacation">Vacation Leave</option>
                    <option value="personal">Personal Leave</option>
                    <option value="emergency">Emergency Leave</option>
                    <option value="maternity">Maternity Leave</option>
                    <option value="paternity">Paternity Leave</option>
                    <option value="other">Other</option>
                  </select>
                </div>

                <div class="form-row">
                  <div class="form-group">
                    <label>Start Date <span class="required">*</span></label>
                    <input 
                      type="date" 
                      v-model="leaveForm.start_date" 
                      required 
                      class="form-control"
                      :min="minDate"
                    >
                  </div>
                  <div class="form-group">
                    <label>End Date <span class="required">*</span></label>
                    <input 
                      type="date" 
                      v-model="leaveForm.end_date" 
                      required 
                      class="form-control"
                      :min="leaveForm.start_date || minDate"
                    >
                  </div>
                </div>

                <div class="form-group">
                  <label>Reason <span class="required">*</span></label>
                  <textarea 
                    v-model="leaveForm.reason" 
                    required 
                    rows="4"
                    class="form-control"
                    placeholder="Please provide a reason for your leave request (minimum 10 characters)"
                    minlength="10"
                  ></textarea>
                  <small class="form-text">{{ leaveForm.reason.length }}/10 characters minimum</small>
                </div>

                <div v-if="leaveError" class="alert alert-error">
                  {{ leaveError }}
                </div>

                <div v-if="leaveSuccess" class="alert alert-success">
                  {{ leaveSuccess }}
                </div>

                <div class="form-actions">
                  <button type="button" @click="closeLeaveModal" class="btn-secondary">
                    Cancel
                  </button>
                  <button type="submit" :disabled="submittingLeave" class="btn-primary">
                    <span v-if="submittingLeave">
                      <i class="bi bi-hourglass-split spinning"></i>
                      Submitting...
                    </span>
                    <span v-else>
                      <i class="bi bi-send"></i>
                      Submit Request
                    </span>
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import { getStoredUser } from '../services/authService'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import Swal from 'sweetalert2'
import '../assets/style2.css'

// Get logged-in user
const currentUser = getStoredUser()
const userId = currentUser?.id || null

const sidebarOpen = ref(false)
const currentDate = ref(new Date())
const selectedView = ref('month')
const selectedDay = ref(null)
const selectedDayData = ref([])
const loading = ref(false)
const attendanceData = ref({})
const leaveData = ref([])
const showLeaveModal = ref(false)
const submittingLeave = ref(false)
const leaveError = ref('')
const leaveSuccess = ref('')
const leaveForm = ref({
  user_id: userId,
  leave_type: '',
  start_date: '',
  end_date: '',
  reason: ''
})

const minDate = computed(() => {
  const today = new Date()
  return today.toISOString().split('T')[0]
})

const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const currentMonthYear = computed(() => {
  return currentDate.value.toLocaleDateString('en-US', { 
    month: 'long', 
    year: 'numeric' 
  })
})

const calendarDays = computed(() => {
  const year = currentDate.value.getFullYear()
  const month = currentDate.value.getMonth()
  
  const firstDay = new Date(year, month, 1)
  const lastDay = new Date(year, month + 1, 0)
  const prevLastDay = new Date(year, month, 0)
  
  const firstDayWeek = firstDay.getDay()
  const lastDate = lastDay.getDate()
  const prevLastDate = prevLastDay.getDate()
  
  const days = []
  
  // Previous month days
  for (let i = firstDayWeek - 1; i >= 0; i--) {
    const date = new Date(year, month - 1, prevLastDate - i)
    days.push({
      date,
      currentMonth: false,
      isToday: false,
      isWeekend: date.getDay() === 0 || date.getDay() === 6,
      attendance: null,
      events: []
    })
  }
  
  // Current month days
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  
  for (let i = 1; i <= lastDate; i++) {
    const date = new Date(year, month, i)
    const dateKey = formatDateKey(date)
    const isToday = date.getTime() === today.getTime()
    
    // Find leave for this date
    const dayLeave = leaveData.value.find(leave => {
      const leaveStart = new Date(leave.start_date)
      const leaveEnd = new Date(leave.end_date)
      leaveStart.setHours(0, 0, 0, 0)
      leaveEnd.setHours(0, 0, 0, 0)
      date.setHours(0, 0, 0, 0)
      return date >= leaveStart && date <= leaveEnd
    })
    
    days.push({
      date,
      currentMonth: true,
      isToday,
      isWeekend: date.getDay() === 0 || date.getDay() === 6,
      attendance: attendanceData.value[dateKey],
      leave: dayLeave,
      events: []
    })
  }
  
  // Next month days
  const remainingDays = 42 - days.length
  for (let i = 1; i <= remainingDays; i++) {
    const date = new Date(year, month + 1, i)
    days.push({
      date,
      currentMonth: false,
      isToday: false,
      isWeekend: date.getDay() === 0 || date.getDay() === 6,
      attendance: null,
      events: []
    })
  }
  
  return days
})

const formatDateKey = (date) => {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

const fetchUserLeaves = async () => {
  if (!userId) return
  
  try {
    const year = currentDate.value.getFullYear()
    const month = currentDate.value.getMonth() + 1
    
    const startDate = new Date(year, month - 1, 1)
    const endDate = new Date(year, month, 0)
    
    const response = await axios.get('/api/leaves', {
      params: {
        user_id: userId,
        start_date: formatDateKey(startDate),
        end_date: formatDateKey(endDate)
      }
    })
    
    // Filter out declined leaves - only show pending and approved
    leaveData.value = (response.data.leaves || []).filter(leave => leave.status !== 'declined')
  } catch (error) {
    console.error('Error fetching user leaves:', error)
    leaveData.value = []
  }
}

const fetchMonthAttendance = async () => {
  try {
    const year = currentDate.value.getFullYear()
    const month = currentDate.value.getMonth() + 1
    
    const startDate = new Date(year, month - 1, 1)
    const endDate = new Date(year, month, 0)
    
    const response = await axios.get('/api/attendance/calendar', {
      params: {
        start_date: formatDateKey(startDate),
        end_date: formatDateKey(endDate)
      }
    })
    
    // Process attendance data by date
    const data = {}
    if (response.data.attendance) {
      response.data.attendance.forEach(item => {
        if (!data[item.date]) {
          data[item.date] = {
            present: 0,
            absent: 0,
            total: 0
          }
        }
        
        data[item.date].total++
        if (item.time_in && item.time_out) {
          data[item.date].present++
        } else {
          data[item.date].absent++
        }
      })
    }
    
    attendanceData.value = data
  } catch (error) {
    console.error('Error fetching month attendance:', error)
    attendanceData.value = {}
  }
}

const fetchDayDetails = async (date) => {
  loading.value = true
  try {
    const dateKey = formatDateKey(date)
    const response = await axios.get('/api/attendance/day', {
      params: { date: dateKey }
    })
    selectedDayData.value = response.data.attendance || []
  } catch (error) {
    console.error('Error fetching day details:', error)
    selectedDayData.value = []
  } finally {
    loading.value = false
  }
}

const selectDay = (day) => {
  if (!day.currentMonth) return
  selectedDay.value = day
  fetchDayDetails(day.date)
}

const previousMonth = () => {
  currentDate.value = new Date(
    currentDate.value.getFullYear(),
    currentDate.value.getMonth() - 1,
    1
  )
}

const nextMonth = () => {
  currentDate.value = new Date(
    currentDate.value.getFullYear(),
    currentDate.value.getMonth() + 1,
    1
  )
}

const goToToday = () => {
  currentDate.value = new Date()
}

const formatDetailDate = (date) => {
  return date.toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
    year: 'numeric'
  })
}

const getInitials = (name) => {
  if (!name) return '??'
  return name
    .split(' ')
    .map(n => n[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

const getAttendanceClass = (attendance) => {
  if (!attendance) return ''
  const presentRate = attendance.present / attendance.total
  if (presentRate >= 0.8) return 'high'
  if (presentRate >= 0.5) return 'medium'
  return 'low'
}

const getRecordStatus = (record) => {
  // Check if this record has an associated leave
  if (record.leave_id && record.leave) {
    if (record.leave.status === 'approved') {
      return `On Leave (${formatLeaveTypeShort(record.leave.leave_type)})`
    } else if (record.leave.status === 'pending') {
      return `Leave Pending (${formatLeaveTypeShort(record.leave.leave_type)})`
    }
  }
  
  if (!record.time_in) return 'Absent'
  if (!record.time_out) return 'Clocked In'
  return 'Complete'
}

const getRecordStatusClass = (record) => {
  // Check if this record has an associated leave
  if (record.leave_id && record.leave) {
    if (record.leave.status === 'approved') return 'info'
    if (record.leave.status === 'pending') return 'warning'
  }
  
  if (!record.time_in) return 'danger'
  if (!record.time_out) return 'warning'
  return 'success'
}

const formatLeaveTypeShort = (type) => {
  const types = {
    sick: 'Sick',
    vacation: 'Vacation',
    personal: 'Personal',
    emergency: 'Emergency',
    maternity: 'Maternity',
    paternity: 'Paternity',
    other: 'Other'
  }
  return types[type] || type
}

const openLeaveModal = () => {
  if (selectedDay.value) {
    // Check if there's already a pending or approved leave on this day
    const existingLeave = leaveData.value.find(leave => {
      if (leave.status === 'declined') return false // Declined leaves are okay
      
      const selectedDate = new Date(selectedDay.value.date)
      const leaveStart = new Date(leave.start_date)
      const leaveEnd = new Date(leave.end_date)
      
      // Normalize dates to midnight
      selectedDate.setHours(0, 0, 0, 0)
      leaveStart.setHours(0, 0, 0, 0)
      leaveEnd.setHours(0, 0, 0, 0)
      
      // Check if selected date is within leave range
      return selectedDate >= leaveStart && selectedDate <= leaveEnd
    })
    
    if (existingLeave) {
      Swal.fire({
        icon: 'warning',
        title: 'Leave Already Exists',
        text: `You already have a ${existingLeave.status} ${formatLeaveTypeShort(existingLeave.leave_type).toLowerCase()} on this date. Please choose a different date.`,
        confirmButtonColor: '#ffc107'
      })
      return
    }
    
    leaveForm.value.start_date = formatDateKey(selectedDay.value.date)
    leaveForm.value.end_date = formatDateKey(selectedDay.value.date)
  }
  leaveError.value = ''
  leaveSuccess.value = ''
  showLeaveModal.value = true
}

const closeLeaveModal = () => {
  showLeaveModal.value = false
  leaveForm.value = {
    user_id: userId,
    leave_type: '',
    start_date: '',
    end_date: '',
    reason: ''
  }
  leaveError.value = ''
  leaveSuccess.value = ''
}

const submitLeave = async () => {
  submittingLeave.value = true
  leaveError.value = ''
  leaveSuccess.value = ''

  try {
    const response = await axios.post('/api/leaves', leaveForm.value)
    leaveSuccess.value = response.data.message || 'Leave request submitted successfully!'
    
    // Refresh leave data
    await fetchUserLeaves()
    
    // Close modal after 2 seconds
    setTimeout(() => {
      closeLeaveModal()
    }, 2000)
  } catch (error) {
    leaveError.value = error.response?.data?.message || 'Failed to submit leave request'
    if (error.response?.data?.errors) {
      const errors = Object.values(error.response.data.errors).flat()
      leaveError.value = errors.join(', ')
    }
  } finally {
    submittingLeave.value = false
  }
}

watch(currentDate, () => {
  fetchMonthAttendance()
  fetchUserLeaves()
})

onMounted(() => {
  fetchMonthAttendance()
  fetchUserLeaves()
})
</script>
