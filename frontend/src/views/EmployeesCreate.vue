<template>
  <div class="dashboard-layout">
    <Sidebar :isOpen="sidebarOpen" />
    <div class="main-content">
      <HeaderBar currentPage="Add Employee" @toggle-sidebar="toggleSidebar" />
      <div class="content-area">
        <div class="page-header">
          <h1 class="page-title">Add New Employee</h1>
        </div>
        <div class="card">
          <div class="card-body">
            <form @submit.prevent="submitForm">
              <div class="form-row">
                <div class="form-group" style="display:none">
                  <label>Employee No *</label>
                  <div class="emp-no-display">{{ employee.emp_no }}</div>
                </div>
                <div class="form-group">
                  <label>First Name *</label>
                  <input type="text" v-model="employee.first_name" required>
                </div>
                <div class="form-group">
                  <label>Middle Name</label>
                  <input type="text" v-model="employee.middle_name">
                </div>
                <div class="form-group">
                  <label>Last Name *</label>
                  <input type="text" v-model="employee.last_name" required>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Email *</label>
                  <input type="email" v-model="employee.email" required>
                </div>
                <div class="form-group">
                  <label>Role *</label>
                  <select v-model="employee.role" required>
                    <option value="admin">Admin</option>
                    <option value="employee">Employee</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Department *</label>
                  <select v-model="employee.department" required>
                    <option value="">Select Department</option>
                    <option value="IT">IT</option>
                    <option value="HR">HR</option>
                    <option value="Sales">Sales</option>
                    <option value="Marketing">Marketing</option>
                    <option value="Finance">Finance</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Position *</label>
                  <input type="text" v-model="employee.position" required>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Date Hired *</label>
                  <input type="date" v-model="employee.date_hired" required>
                </div>
                <div class="form-group">
                  <label>Status *</label>
                  <select v-model="employee.status" required>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Password *</label>
                  <input type="password" v-model="employee.password" required>
                </div>
              </div>
              <div class="form-actions responsive-actions">
                <button type="submit" class="btn-primary">Save Employee</button>
                <router-link to="/employees" class="btn-outline">Cancel</router-link>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import { useRouter } from 'vue-router'
import { getNextEmpNo, createEmployee } from '../services/employeeService.js'
import Swal from 'sweetalert2'

const sidebarOpen = ref(false)
const router = useRouter()

const employee = ref({
  emp_no: '',
  first_name: '',
  middle_name: '',
  last_name: '',
  email: '',
  role: 'employee',
  department: '',
  position: '',
  date_hired: '',
  status: 'Active',
  password: ''
})

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const submitForm = async () => {
  try {
    console.log('Submitting employee:', employee.value)
    await createEmployee(employee.value)
    
    Swal.fire({
      title: 'Success!',
      text: 'Employee successfully created',
      icon: 'success',
      confirmButtonColor: '#1e40af'
    }).then(() => {
      router.push('/employees')
    })
  } catch (error) {
    console.error('Submit error:', error)
    Swal.fire({
      title: 'Error!',
      text: error.message || 'Failed to create employee',
      icon: 'error',
      confirmButtonColor: '#dc2626'
    })
  }
}

onMounted(async () => {
  employee.value.emp_no = await getNextEmpNo()
})
</script>
