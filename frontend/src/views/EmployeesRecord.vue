<template>
  <div class="dashboard-layout">
    <Sidebar :isOpen="sidebarOpen" />
    <div class="main-content">
      <HeaderBar currentPage="Employee Details" @toggle-sidebar="toggleSidebar" />
      <div class="content-area">
        <div class="page-header">
          <h1 class="page-title">Employee Details</h1>
          <div class="header-actions">
            <button @click="toggleEditMode" class="btn-edit" :class="{ 'btn-cancel': isEditing }">
              <i :class="isEditing ? 'bi bi-x-circle' : 'bi bi-pencil-square'"></i>
              {{ isEditing ? 'Cancel' : 'Edit' }}
            </button>
            <router-link to="/employees" class="btn-outline">
              <i class="bi bi-arrow-left"></i>
              Back to List
            </router-link>
          </div>
        </div>

        <div v-if="employee" class="employee-details">
          <div class="card">
            <div class="card-header">
              <h3>Personal Information</h3>
            </div>
            <div class="card-body">
              <div class="detail-grid">
                <div class="detail-item">
                  <label>Employee No:</label>
                  <span>{{ employee.emp_no }}</span>
                </div>
                <div class="detail-item">
                  <label>First Name:</label>
                  <input v-if="isEditing" v-model="editForm.first_name" type="text" class="edit-input" />
                  <span v-else>{{ employee.first_name }}</span>
                </div>
                <div class="detail-item">
                  <label>Middle Name:</label>
                  <input v-if="isEditing" v-model="editForm.middle_name" type="text" class="edit-input" />
                  <span v-else>{{ employee.middle_name || 'N/A' }}</span>
                </div>
                <div class="detail-item">
                  <label>Last Name:</label>
                  <input v-if="isEditing" v-model="editForm.last_name" type="text" class="edit-input" />
                  <span v-else>{{ employee.last_name }}</span>
                </div>
                <div class="detail-item">
                  <label>Email:</label>
                  <input v-if="isEditing" v-model="editForm.email" type="email" class="edit-input" />
                  <span v-else>{{ employee.email }}</span>
                </div>
                <div class="detail-item">
                  <label>Role:</label>
                  <select v-if="isEditing" v-model="editForm.role" class="edit-input">
                    <option value="admin">Admin</option>
                    <option value="employee">Employee</option>
                  </select>
                  <span v-else class="role-badge">{{ employee.role }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <h3>Employment Information</h3>
            </div>
            <div class="card-body">
              <div class="detail-grid">
                <div class="detail-item">
                  <label>Department:</label>
                  <input v-if="isEditing" v-model="editForm.department" type="text" class="edit-input" />
                  <span v-else>{{ employee.department }}</span>
                </div>
                <div class="detail-item">
                  <label>Position:</label>
                  <input v-if="isEditing" v-model="editForm.position" type="text" class="edit-input" />
                  <span v-else>{{ employee.position }}</span>
                </div>
                <div class="detail-item">
                  <label>Date Hired:</label>
                  <input v-if="isEditing" v-model="editForm.date_hired" type="date" class="edit-input" />
                  <span v-else>{{ employee.date_hired }}</span>
                </div>
                <div class="detail-item">
                  <label>Status:</label>
                  <select v-if="isEditing" v-model="editForm.status" class="edit-input">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                  </select>
                  <span v-else :class="['status-badge', employee.status.toLowerCase()]">
                    {{ employee.status }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div v-if="isEditing" class="form-actions">
            <button @click="saveChanges" class="btn-save">
              <i class="bi bi-check-circle"></i>
              Save Changes
            </button>
          </div>
        </div>

        <div v-else class="loading">
          <p>Loading employee details...</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import '../assets/style2.css'

const route = useRoute()
const sidebarOpen = ref(false)
const employee = ref(null)
const isEditing = ref(false)
const editForm = ref({
  first_name: '',
  middle_name: '',
  last_name: '',
  email: '',
  role: '',
  department: '',
  position: '',
  date_hired: '',
  status: ''
})

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const toggleEditMode = () => {
  if (!isEditing.value) {
    // Entering edit mode - populate form with current values
    editForm.value = {
      first_name: employee.value.first_name,
      middle_name: employee.value.middle_name || '',
      last_name: employee.value.last_name,
      email: employee.value.email,
      role: employee.value.role,
      department: employee.value.department,
      position: employee.value.position,
      date_hired: employee.value.date_hired,
      status: employee.value.status
    }
    isEditing.value = true
  } else {
    // Canceling edit mode
    isEditing.value = false
  }
}

const saveChanges = async () => {
  try {
    const empNo = route.params.empNo
    const response = await axios.put(`/api/users/${empNo}`, editForm.value)
    
    // Update the employee data with the response
    employee.value = response.data
    isEditing.value = false
    
    Swal.fire({
      icon: 'success',
      title: 'Success!',
      text: 'Employee updated successfully',
      showConfirmButton: false,
      timer: 1500
    })
  } catch (error) {
    console.error('Failed to update employee:', error)
    Swal.fire({
      icon: 'error',
      title: 'Error!',
      text: error.response?.data?.message || 'Failed to update employee',
      confirmButtonColor: '#1e40af'
    })
  }
}

const fetchEmployeeDetails = async () => {
  try {
    const empNo = route.params.empNo
    const response = await axios.get(`/api/users/${empNo}`)
    employee.value = response.data
  } catch (error) {
    console.error('Failed to fetch employee details:', error)
  }
}

onMounted(() => {
  fetchEmployeeDetails()
})
</script>
