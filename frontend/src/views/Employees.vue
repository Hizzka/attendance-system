<template>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <Sidebar :isOpen="sidebarOpen" />

    <!-- Main Content -->
    <div class="main-content">
      <!-- Top Bar -->
      <HeaderBar currentPage="Employees" @toggle-sidebar="toggleSidebar" />

      <!-- Employees Content -->
      <div class="content-area">
        <div class="page-header">
          <h1 class="page-title">Employees</h1>
          <router-link to="/employees/create" class="btn-primary">
            <i class="bi bi-plus-circle"></i>
            Add Employee
          </router-link>
        </div>

        <!-- Employees Table -->
        <div class="card">
          <div class="card-header">
            <h3>Employee List</h3>
            <div class="table-controls">
              <input 
                type="text" 
                class="search-input" 
                placeholder="Search employees..."
                v-model="searchQuery"
              >
              <select class="filter-select" v-model="filterDepartment">
                <option value="">All Departments</option>
                <option value="IT">IT</option>
                <option value="HR">HR</option>
                <option value="Sales">Sales</option>
                <option value="Marketing">Marketing</option>
                <option value="Finance">Finance</option>
              </select>
            </div>
          </div>
          <div class="card-body">
            <table class="data-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Employee</th>
                  <th>Email</th>
                  <th>Department</th>
                  <th>Position</th>
                  <th>Join Date</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="employee in paginatedEmployees" :key="employee.id">
                  <td>{{ employee.id }}</td>
                  <td>
                    <span>{{ employee.name }}</span>
                  </td>
                  <td>{{ employee.email }}</td>
                  <td>{{ employee.department }}</td>
                  <td>{{ employee.position }}</td>
                  <td>{{ employee.joinDate }}</td>
                  <td>
                    <span :class="['status-badge', employee.status.toLowerCase()]">
                      {{ employee.status }}
                    </span>
                  </td>
                  <td>
                    <div class="action-buttons">
                      <router-link :to="`/employees/${employee.id}`" class="btn-view" title="View Details">
                        View Details
                      </router-link>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Pagination -->
            <div class="pagination">
              <button 
                class="pagination-btn" 
                :disabled="currentPage === 1"
                @click="currentPage--"
              >
                <i class="bi bi-chevron-left"></i>
                Previous
              </button>
              
              <div class="pagination-pages">
                <button 
                  v-for="page in totalPages" 
                  :key="page"
                  :class="['pagination-page', { active: currentPage === page }]"
                  @click="currentPage = page"
                >
                  {{ page }}
                </button>
              </div>

              <button 
                class="pagination-btn"
                :disabled="currentPage === totalPages"
                @click="currentPage++"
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
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import { getAllEmployees } from '../services/employeeService.js'

const sidebarOpen = ref(false)
const searchQuery = ref('')
const filterDepartment = ref('')
const currentPage = ref(1)
const itemsPerPage = 10

const employees = ref([])

const fetchEmployees = async () => {
  try {
    const data = await getAllEmployees()
    employees.value = data.map(user => ({
      id: user.emp_no,
      name: `${user.first_name} ${user.middle_name ? user.middle_name + ' ' : ''}${user.last_name}`,
      email: user.email,
      department: user.department,
      position: user.position,
      joinDate: user.date_hired,
      status: user.status
    }))
  } catch (error) {
    console.error('Failed to fetch employees:', error)
  }
}

onMounted(() => {
  fetchEmployees()
})

const activeEmployees = computed(() => {
  return employees.value.filter(emp => emp.status === 'Active').length
})

const filteredEmployees = computed(() => {
  return employees.value.filter(emp => {
    const matchesSearch = emp.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                         emp.email.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                         emp.id.toLowerCase().includes(searchQuery.value.toLowerCase())
    const matchesDepartment = !filterDepartment.value || emp.department === filterDepartment.value
    return matchesSearch && matchesDepartment
  })
})

const totalPages = computed(() => {
  return Math.ceil(filteredEmployees.value.length / itemsPerPage)
})

const paginatedEmployees = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage
  const end = start + itemsPerPage
  return filteredEmployees.value.slice(start, end)
})

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}
</script>
