<template>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <Sidebar :isOpen="sidebarOpen" />

    <!-- Main Content -->
    <div class="main-content">
      <!-- Top Bar -->
      <HeaderBar :currentPage="isAdmin ? 'Manage Requests' : 'My Leave Requests'" @toggle-sidebar="toggleSidebar" />

      <!-- Content Area -->
      <div class="content-area">
        <h1 class="page-title">{{ isAdmin ? 'Manage Leave Requests' : 'My Leave Requests' }}</h1>

        <!-- Filters -->
        <div class="filters-card">
          <div class="filter-group">
            <label>Status:</label>
            <select v-model="filterStatus" @change="fetchRequests" class="filter-select">
              <option value="">All Requests</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="declined">Declined</option>
            </select>
          </div>

          <div class="filter-group">
            <label>Leave Type:</label>
            <select v-model="filterLeaveType" @change="fetchRequests" class="filter-select">
              <option value="">All Types</option>
              <option value="sick">Sick Leave</option>
              <option value="vacation">Vacation</option>
              <option value="personal">Personal</option>
              <option value="emergency">Emergency</option>
              <option value="maternity">Maternity</option>
              <option value="paternity">Paternity</option>
              <option value="other">Other</option>
            </select>
          </div>

          <div class="filter-group">
            <button @click="fetchRequests" class="btn-refresh" :disabled="loading">
              <i class="bi bi-arrow-clockwise" :class="{ spinning: loading }"></i>
              Refresh
            </button>
          </div>
        </div>

        <!-- Stats Cards (Admin Only) -->
        <div v-if="isAdmin" class="stats-grid">
          <div class="stat-card yellow">
            <div class="stat-icon">
              <i class="bi bi-hourglass-split"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ pendingCount }}</div>
              <div class="stat-label">Pending Requests</div>
            </div>
          </div>

          <div class="stat-card green">
            <div class="stat-icon">
              <i class="bi bi-check-circle-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ approvedCount }}</div>
              <div class="stat-label">Approved</div>
            </div>
          </div>

          <div class="stat-card red">
            <div class="stat-icon">
              <i class="bi bi-x-circle-fill"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ declinedCount }}</div>
              <div class="stat-label">Declined</div>
            </div>
          </div>

          <div class="stat-card blue">
            <div class="stat-icon">
              <i class="bi bi-calendar-range"></i>
            </div>
            <div class="stat-details">
              <div class="stat-value">{{ totalDays }}</div>
              <div class="stat-label">Total Days</div>
            </div>
          </div>
        </div>

        <!-- Requests Table -->
        <div class="card">
          <div class="card-header">
            <h3>Leave Requests</h3>
          </div>
          <div class="card-body">
            <div v-if="loading" class="loading-state">
              <div class="spinner"></div>
              <p>Loading requests...</p>
            </div>

            <div v-else-if="requests.length === 0" class="empty-state">
              <i class="bi bi-inbox"></i>
              <p>No leave requests found</p>
            </div>

            <div v-else class="table-responsive">
              <table class="data-table">
                <thead>
                  <tr>
                    <th v-if="isAdmin">Employee</th>
                    <th>Leave Type</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="request in paginatedRequests" :key="request.id">
                    <td v-if="isAdmin">
                      <div class="employee-cell">
                        <div class="emp-info">
                          <span class="emp-name">{{ getFullName(request.user) }}</span>
                          <span class="emp-dept">{{ request.user?.department || 'N/A' }}</span>
                        </div>
                      </div>
                    </td>
                    <td>
                      <span class="type-badge" :class="getLeaveTypeClass(request.leave_type)">
                        <i :class="getLeaveTypeIcon(request.leave_type)"></i>
                        {{ formatLeaveType(request.leave_type) }}
                      </span>
                    </td>
                    <td>{{ formatDate(request.start_date) }}</td>
                    <td>{{ formatDate(request.end_date) }}</td>
                    <td>
                      <span class="days-badge">
                        <i class="bi bi-calendar-day"></i>
                        {{ request.days_count }} day(s)
                      </span>
                    </td>
                    <td>
                      <div class="reason-cell" :title="request.reason">
                        {{ truncateText(request.reason, 50) }}
                      </div>
                    </td>
                    <td>
                      <span class="status-badge" :class="request.status">
                        {{ capitalizeFirst(request.status) }}
                      </span>
                    </td>
                    <td>
                      <div class="action-buttons">
                        <button 
                          v-if="isAdmin && request.status === 'pending'"
                          @click="openApproveModal(request)"
                          class="btn-action approve"
                          title="Approve"
                        >
                          <i class="bi bi-check-lg"></i>
                        </button>
                        <button 
                          v-if="isAdmin && request.status === 'pending'"
                          @click="openDeclineModal(request)"
                          class="btn-action decline"
                          title="Decline"
                        >
                          <i class="bi bi-x-lg"></i>
                        </button>
                        <button 
                          @click="openDetailsModal(request)"
                          class="btn-action details"
                          title="View Details"
                        >
                          <i class="bi bi-eye"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <div v-if="requests.length > 0" class="pagination">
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

    <!-- Approve Modal -->
    <div v-if="showApproveModal" class="modal-overlay" @click="closeApproveModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3><i class="bi bi-check-circle"></i> Approve Leave Request</h3>
          <button @click="closeApproveModal" class="btn-close">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="confirm-details">
            <p><strong>Employee:</strong> {{ getFullName(selectedRequest?.user) }}</p>
            <p><strong>Leave Type:</strong> {{ formatLeaveType(selectedRequest?.leave_type) }}</p>
            <p><strong>Duration:</strong> {{ formatDate(selectedRequest?.start_date) }} - {{ formatDate(selectedRequest?.end_date) }}</p>
            <p><strong>Days:</strong> {{ selectedRequest?.days_count }} day(s)</p>
            <p><strong>Reason:</strong> {{ selectedRequest?.reason }}</p>
          </div>
          <div class="form-group">
            <label>Remarks (Optional):</label>
            <textarea 
              v-model="approvalRemarks" 
              placeholder="Add any remarks or comments..."
              rows="3"
              class="form-textarea"
            ></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="closeApproveModal" class="btn-secondary">Cancel</button>
          <button @click="approveRequest" class="btn-success" :disabled="processing">
            <i class="bi bi-check-lg"></i>
            {{ processing ? 'Approving...' : 'Approve Request' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Decline Modal -->
    <div v-if="showDeclineModal" class="modal-overlay" @click="closeDeclineModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3><i class="bi bi-x-circle"></i> Decline Leave Request</h3>
          <button @click="closeDeclineModal" class="btn-close">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="confirm-details">
            <p><strong>Employee:</strong> {{ getFullName(selectedRequest?.user) }}</p>
            <p><strong>Leave Type:</strong> {{ formatLeaveType(selectedRequest?.leave_type) }}</p>
            <p><strong>Duration:</strong> {{ formatDate(selectedRequest?.start_date) }} - {{ formatDate(selectedRequest?.end_date) }}</p>
            <p><strong>Days:</strong> {{ selectedRequest?.days_count }} day(s)</p>
            <p><strong>Reason:</strong> {{ selectedRequest?.reason }}</p>
          </div>
          <div class="form-group">
            <label>Reason for Decline <span class="required">*</span>:</label>
            <textarea 
              v-model="declineRemarks" 
              placeholder="Please provide a reason for declining this request..."
              rows="3"
              class="form-textarea"
              required
            ></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="closeDeclineModal" class="btn-secondary">Cancel</button>
          <button @click="declineRequest" class="btn-danger" :disabled="processing || !declineRemarks">
            <i class="bi bi-x-lg"></i>
            {{ processing ? 'Declining...' : 'Decline Request' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Details Modal -->
    <div v-if="showDetailsModal" class="modal-overlay" @click="closeDetailsModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3><i class="bi bi-info-circle"></i> Leave Request Details</h3>
          <button @click="closeDetailsModal" class="btn-close">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="details-grid">
            <div class="detail-item">
              <label>Employee:</label>
              <p>{{ getFullName(selectedRequest?.user) }}</p>
            </div>
            <div class="detail-item">
              <label>Department:</label>
              <p>{{ selectedRequest?.user?.department || 'N/A' }}</p>
            </div>
            <div class="detail-item">
              <label>Position:</label>
              <p>{{ selectedRequest?.user?.position || 'N/A' }}</p>
            </div>
            <div class="detail-item">
              <label>Leave Type:</label>
              <p>{{ formatLeaveType(selectedRequest?.leave_type) }}</p>
            </div>
            <div class="detail-item">
              <label>Start Date:</label>
              <p>{{ formatDate(selectedRequest?.start_date) }}</p>
            </div>
            <div class="detail-item">
              <label>End Date:</label>
              <p>{{ formatDate(selectedRequest?.end_date) }}</p>
            </div>
            <div class="detail-item">
              <label>Total Days:</label>
              <p>{{ selectedRequest?.days_count }} day(s)</p>
            </div>
            <div class="detail-item">
              <label>Status:</label>
              <p>
                <span class="status-badge" :class="selectedRequest?.status">
                  {{ capitalizeFirst(selectedRequest?.status) }}
                </span>
              </p>
            </div>
            <div class="detail-item full-width">
              <label>Reason:</label>
              <p>{{ selectedRequest?.reason }}</p>
            </div>
            <div class="detail-item full-width" v-if="selectedRequest?.remarks">
              <label>Remarks:</label>
              <p>{{ selectedRequest?.remarks }}</p>
            </div>
            <div class="detail-item" v-if="selectedRequest?.approver">
              <label>Approved/Declined By:</label>
              <p>{{ getFullName(selectedRequest?.approver) }}</p>
            </div>
            <div class="detail-item" v-if="selectedRequest?.approved_at">
              <label>Decision Date:</label>
              <p>{{ formatDateTime(selectedRequest?.approved_at) }}</p>
            </div>
            <div class="detail-item">
              <label>Submitted:</label>
              <p>{{ formatDateTime(selectedRequest?.created_at) }}</p>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="closeDetailsModal" class="btn-secondary">Close</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { getStoredUser } from '../services/authService'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import Swal from 'sweetalert2'
import '../assets/style.css'

const sidebarOpen = ref(false)
const loading = ref(false)
const processing = ref(false)
const requests = ref([])
const filterStatus = ref('')
const filterLeaveType = ref('')
const currentPage = ref(1)
const itemsPerPage = ref(10)

// Modal states
const showApproveModal = ref(false)
const showDeclineModal = ref(false)
const showDetailsModal = ref(false)
const selectedRequest = ref(null)
const approvalRemarks = ref('')
const declineRemarks = ref('')

// Get current user
const currentUser = getStoredUser()
const userId = ref(currentUser?.id || null)
const isAdmin = computed(() => currentUser?.role === 'admin')

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

// Computed stats
const pendingCount = computed(() => {
  return requests.value.filter(r => r.status === 'pending').length
})

const approvedCount = computed(() => {
  return requests.value.filter(r => r.status === 'approved').length
})

const declinedCount = computed(() => {
  return requests.value.filter(r => r.status === 'declined').length
})

const totalDays = computed(() => {
  return requests.value.reduce((sum, r) => sum + (r.days_count || 0), 0)
})

// Pagination
const totalPages = computed(() => {
  return Math.ceil(requests.value.length / itemsPerPage.value)
})

const paginatedRequests = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value
  const end = start + itemsPerPage.value
  return requests.value.slice(start, end)
})

// Fetch requests
const fetchRequests = async () => {
  loading.value = true
  try {
    const params = {}
    if (filterStatus.value) params.status = filterStatus.value
    if (filterLeaveType.value) params.leave_type = filterLeaveType.value
    
    // For employees, only fetch their own requests
    if (!isAdmin.value && userId.value) {
      params.user_id = userId.value
    }

    const response = await axios.get('/api/leaves', { params })
    requests.value = response.data.leaves || []
    currentPage.value = 1
  } catch (error) {
    console.error('Error fetching requests:', error)
    requests.value = []
  } finally {
    loading.value = false
  }
}

// Modal functions
const openApproveModal = (request) => {
  selectedRequest.value = request
  approvalRemarks.value = ''
  showApproveModal.value = true
}

const closeApproveModal = () => {
  showApproveModal.value = false
  selectedRequest.value = null
  approvalRemarks.value = ''
}

const openDeclineModal = (request) => {
  selectedRequest.value = request
  declineRemarks.value = ''
  showDeclineModal.value = true
}

const closeDeclineModal = () => {
  showDeclineModal.value = false
  selectedRequest.value = null
  declineRemarks.value = ''
}

const openDetailsModal = (request) => {
  selectedRequest.value = request
  showDetailsModal.value = true
}

const closeDetailsModal = () => {
  showDetailsModal.value = false
  selectedRequest.value = null
}

// Approve request
const approveRequest = async () => {
  if (!selectedRequest.value) return
  
  processing.value = true
  try {
    const response = await axios.put(`/api/leaves/${selectedRequest.value.id}/status`, {
      status: 'approved',
      approved_by: userId.value,
      remarks: approvalRemarks.value || null
    })

    if (response.data.success) {
      await Swal.fire({
        icon: 'success',
        title: 'Approved!',
        text: 'Leave request has been approved successfully.',
        confirmButtonColor: '#28a745'
      })
      closeApproveModal()
      await fetchRequests()
    }
  } catch (error) {
    console.error('Error approving request:', error)
    await Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'Failed to approve request. Please try again.',
      confirmButtonColor: '#dc3545'
    })
  } finally {
    processing.value = false
  }
}

// Decline request
const declineRequest = async () => {
  if (!selectedRequest.value || !declineRemarks.value) return
  
  processing.value = true
  try {
    const response = await axios.put(`/api/leaves/${selectedRequest.value.id}/status`, {
      status: 'declined',
      approved_by: userId.value,
      remarks: declineRemarks.value
    })

    if (response.data.success) {
      await Swal.fire({
        icon: 'info',
        title: 'Declined',
        text: 'Leave request has been declined.',
        confirmButtonColor: '#6c757d'
      })
      closeDeclineModal()
      await fetchRequests()
    }
  } catch (error) {
    console.error('Error declining request:', error)
    await Swal.fire({
      icon: 'error',
      title: 'Error',
      text: 'Failed to decline request. Please try again.',
      confirmButtonColor: '#dc3545'
    })
  } finally {
    processing.value = false
  }
}

const getFullName = (user) => {
  if (!user) return 'Unknown'
  const parts = [user.first_name, user.middle_name, user.last_name].filter(Boolean)
  return parts.join(' ') || 'Unknown'
}

const formatDate = (date) => {
  if (!date) return 'N/A'
  return new Date(date).toLocaleDateString('en-US', { 
    month: 'short', 
    day: 'numeric', 
    year: 'numeric' 
  })
}

const formatDateTime = (datetime) => {
  if (!datetime) return 'N/A'
  return new Date(datetime).toLocaleString('en-US', { 
    month: 'short', 
    day: 'numeric', 
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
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

const getLeaveTypeClass = (type) => {
  const classes = {
    sick: 'sick',
    vacation: 'vacation',
    personal: 'personal',
    emergency: 'emergency',
    maternity: 'maternity',
    paternity: 'paternity',
    other: 'other'
  }
  return classes[type] || 'other'
}

const getLeaveTypeIcon = (type) => {
  const icons = {
    sick: 'bi bi-thermometer-half',
    vacation: 'bi bi-airplane',
    personal: 'bi bi-person',
    emergency: 'bi bi-exclamation-triangle',
    maternity: 'bi bi-heart',
    paternity: 'bi bi-heart',
    other: 'bi bi-calendar-x'
  }
  return icons[type] || 'bi bi-calendar-x'
}

const capitalizeFirst = (str) => {
  if (!str) return ''
  return str.charAt(0).toUpperCase() + str.slice(1)
}

const truncateText = (text, maxLength) => {
  if (!text) return ''
  if (text.length <= maxLength) return text
  return text.substring(0, maxLength) + '...'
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
  fetchRequests()
})
</script>
