<template>
  <div class="dashboard-layout">
    <!-- Sidebar -->
    <Sidebar :isOpen="sidebarOpen" />

    <!-- Main Content -->
    <div class="main-content">
      <!-- Top Bar -->
      <HeaderBar currentPage="Profile" @toggle-sidebar="toggleSidebar" />

      <!-- Profile Content -->
      <div class="content-area">
        <h1 class="page-title">My Profile</h1>

        <div v-if="loading" class="loading-state">
          <div class="spinner"></div>
          <p>Loading profile...</p>
        </div>

        <div v-else-if="user" class="profile-container">
          <!-- Profile Header -->
          <div class="profile-header-card">
            <div class="profile-avatar-section">
              <div class="profile-avatar-large">
                {{ getInitials(user.name) }}
              </div>
              <div class="profile-header-info">
                <h2>{{ user.name }}</h2>
                <p class="profile-position">{{ user.position }} - {{ user.department }}</p>
                <span class="status-badge" :class="user.status.toLowerCase()">{{ user.status }}</span>
              </div>
            </div>
          </div>

          <!-- Profile Details -->
          <div class="profile-grid">
            <!-- Personal Information -->
            <div class="profile-section">
              <div class="section-header">
                <i class="bi bi-person-circle"></i>
                <h3>Personal Information</h3>
                <button v-if="!editingPersonal" @click="editPersonal" class="btn-edit">
                  <i class="bi bi-pencil"></i>
                  Edit
                </button>
              </div>
              <div class="section-content">
                <div class="info-row">
                  <label>Employee Number:</label>
                  <span>{{ user.emp_no }}</span>
                </div>
                <div class="info-row">
                  <label>First Name:</label>
                  <span v-if="!editingPersonal">{{ user.first_name }}</span>
                  <input v-else v-model="editForm.first_name" type="text" class="form-input">
                </div>
                <div class="info-row">
                  <label>Middle Name:</label>
                  <span v-if="!editingPersonal">{{ user.middle_name || '-' }}</span>
                  <input v-else v-model="editForm.middle_name" type="text" class="form-input">
                </div>
                <div class="info-row">
                  <label>Last Name:</label>
                  <span v-if="!editingPersonal">{{ user.last_name }}</span>
                  <input v-else v-model="editForm.last_name" type="text" class="form-input">
                </div>
                <div class="info-row">
                  <label>Email:</label>
                  <span v-if="!editingPersonal">{{ user.email }}</span>
                  <input v-else v-model="editForm.email" type="email" class="form-input">
                </div>
                <div class="info-row">
                  <label>Date Hired:</label>
                  <span>{{ formatDate(user.date_hired) }}</span>
                </div>
                <div class="info-row">
                  <label>Role:</label>
                  <span class="role-badge" :class="user.role">{{ user.role }}</span>
                </div>
              </div>
              <div v-if="editingPersonal" class="section-actions">
                <button @click="savePersonalInfo" class="btn btn-save" :disabled="saving">
                  <i class="bi bi-check-circle"></i>
                  Save Changes
                </button>
                <button @click="cancelEdit" class="btn btn-cancel">
                  <i class="bi bi-x-circle"></i>
                  Cancel
                </button>
              </div>
            </div>

            <!-- Work Information -->
            <div class="profile-section">
              <div class="section-header">
                <i class="bi bi-briefcase"></i>
                <h3>Work Information</h3>
              </div>
              <div class="section-content">
                <div class="info-row">
                  <label>Department:</label>
                  <span>{{ user.department }}</span>
                </div>
                <div class="info-row">
                  <label>Position:</label>
                  <span>{{ user.position }}</span>
                </div>
                <div class="info-row">
                  <label>Status:</label>
                  <span class="status-badge" :class="user.status.toLowerCase()">{{ user.status }}</span>
                </div>
                <div class="info-row">
                  <label>Joined:</label>
                  <span>{{ formatDate(user.created_at) }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Change Password Section -->
          <div class="profile-section">
            <div class="section-header">
              <i class="bi bi-shield-lock"></i>
              <h3>Security</h3>
              <button v-if="!changingPassword" @click="changePassword" class="btn-edit">
                <i class="bi bi-key"></i>
                Change Password
              </button>
            </div>
            <div v-if="changingPassword" class="section-content">
              <div class="info-row">
                <label>Current Password:</label>
                <input v-model="passwordForm.current_password" type="password" class="form-input" placeholder="Enter current password">
              </div>
              <div class="info-row">
                <label>New Password:</label>
                <input v-model="passwordForm.new_password" type="password" class="form-input" placeholder="Enter new password">
              </div>
              <div class="info-row">
                <label>Confirm Password:</label>
                <input v-model="passwordForm.confirm_password" type="password" class="form-input" placeholder="Confirm new password">
              </div>
            </div>
            <div v-if="changingPassword" class="section-actions">
              <button @click="savePassword" class="btn btn-save" :disabled="saving">
                <i class="bi bi-check-circle"></i>
                Update Password
              </button>
              <button @click="cancelPasswordChange" class="btn btn-cancel">
                <i class="bi bi-x-circle"></i>
                Cancel
              </button>
            </div>
          </div>

          <!-- Messages -->
          <div v-if="message" class="message" :class="messageType">
            <i class="bi" :class="messageType === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle'"></i>
            {{ message }}
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { getStoredUser } from '../services/authService'
import Sidebar from '../components/Sidebar.vue'
import HeaderBar from '../components/HeaderBar.vue'
import '../assets/style.css'

const sidebarOpen = ref(false)
const loading = ref(false)
const saving = ref(false)
const user = ref(null)
const editingPersonal = ref(false)
const changingPassword = ref(false)
const message = ref('')
const messageType = ref('success')

const editForm = ref({
  first_name: '',
  middle_name: '',
  last_name: '',
  email: ''
})

const passwordForm = ref({
  current_password: '',
  new_password: '',
  confirm_password: ''
})

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const fetchUserProfile = async () => {
  loading.value = true
  try {
    const currentUser = getStoredUser()
    if (!currentUser) {
      window.location.href = '/login'
      return
    }
    
    const response = await axios.get(`/api/users/id/${currentUser.id}`)
    user.value = response.data
  } catch (error) {
    console.error('Error fetching profile:', error)
    showMessage('Failed to load profile', 'error')
  } finally {
    loading.value = false
  }
}

const editPersonal = () => {
  editForm.value = {
    first_name: user.value.first_name,
    middle_name: user.value.middle_name || '',
    last_name: user.value.last_name,
    email: user.value.email
  }
  editingPersonal.value = true
}

const cancelEdit = () => {
  editingPersonal.value = false
  editForm.value = {
    first_name: '',
    middle_name: '',
    last_name: '',
    email: ''
  }
}

const savePersonalInfo = async () => {
  saving.value = true
  try {
    const response = await axios.put(`/api/users/id/${user.value.id}`, editForm.value)
    user.value = response.data
    editingPersonal.value = false
    showMessage('Profile updated successfully', 'success')
  } catch (error) {
    console.error('Error updating profile:', error)
    showMessage(error.response?.data?.message || 'Failed to update profile', 'error')
  } finally {
    saving.value = false
  }
}

const changePassword = () => {
  changingPassword.value = true
  passwordForm.value = {
    current_password: '',
    new_password: '',
    confirm_password: ''
  }
}

const cancelPasswordChange = () => {
  changingPassword.value = false
  passwordForm.value = {
    current_password: '',
    new_password: '',
    confirm_password: ''
  }
}

const savePassword = async () => {
  if (passwordForm.value.new_password !== passwordForm.value.confirm_password) {
    showMessage('Passwords do not match', 'error')
    return
  }

  if (passwordForm.value.new_password.length < 6) {
    showMessage('Password must be at least 6 characters', 'error')
    return
  }

  saving.value = true
  try {
    await axios.post(`/api/users/${user.value.id}/change-password`, {
      current_password: passwordForm.value.current_password,
      new_password: passwordForm.value.new_password
    })
    changingPassword.value = false
    passwordForm.value = {
      current_password: '',
      new_password: '',
      confirm_password: ''
    }
    showMessage('Password changed successfully', 'success')
  } catch (error) {
    console.error('Error changing password:', error)
    showMessage(error.response?.data?.message || 'Failed to change password', 'error')
  } finally {
    saving.value = false
  }
}

const formatDate = (date) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('en-US', { 
    month: 'long', 
    day: 'numeric', 
    year: 'numeric' 
  })
}

const getInitials = (name) => {
  if (!name) return '?'
  const names = name.split(' ')
  if (names.length >= 2) {
    return (names[0][0] + names[names.length - 1][0]).toUpperCase()
  }
  return name.substring(0, 2).toUpperCase()
}

const showMessage = (msg, type = 'success') => {
  message.value = msg
  messageType.value = type
  setTimeout(() => {
    message.value = ''
  }, 3000)
}

onMounted(() => {
  fetchUserProfile()
})
</script>

<style scoped>
.profile-container {
  max-width: 1200px;
  margin: 0 auto;
}

.profile-header-card {
  background: white;
  border-radius: 12px;
  padding: 2rem;
  margin-bottom: 2rem;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.profile-avatar-section {
  display: flex;
  align-items: center;
  gap: 2rem;
}

.profile-avatar-large {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3rem;
  font-weight: bold;
  flex-shrink: 0;
}

.profile-header-info h2 {
  margin: 0 0 0.5rem 0;
  font-size: 2rem;
  color: #2c3e50;
}

.profile-position {
  color: #7f8c8d;
  font-size: 1.1rem;
  margin: 0 0 0.75rem 0;
}

.profile-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
  gap: 2rem;
  margin-bottom: 2rem;
}

.profile-section {
  background: white;
  border-radius: 12px;
  padding: 2rem;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.section-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1.5rem;
  padding-bottom: 1rem;
  border-bottom: 2px solid #f0f0f0;
}

.section-header i {
  font-size: 1.5rem;
  color: #667eea;
}

.section-header h3 {
  margin: 0;
  flex: 1;
  font-size: 1.25rem;
  color: #2c3e50;
}

.btn-edit {
  background: transparent;
  border: 1px solid #667eea;
  color: #667eea;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.9rem;
  transition: all 0.3s;
}

.btn-edit:hover {
  background: #667eea;
  color: white;
}

.section-content {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.info-row {
  display: grid;
  grid-template-columns: 160px 1fr;
  gap: 1rem;
  align-items: center;
}

.info-row label {
  font-weight: 600;
  color: #555;
  font-size: 0.95rem;
}

.info-row span {
  color: #2c3e50;
  font-size: 1rem;
}

.form-input {
  padding: 0.5rem 0.75rem;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 1rem;
  transition: border-color 0.3s;
}

.form-input:focus {
  outline: none;
  border-color: #667eea;
}

.role-badge {
  display: inline-block;
  padding: 0.35rem 1rem;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
}

.role-badge.admin {
  background: #e74c3c;
  color: white;
}

.role-badge.employee {
  background: #3498db;
  color: white;
}

.status-badge {
  display: inline-block;
  padding: 0.35rem 1rem;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
}

.status-badge.active {
  background: #d4edda;
  color: #155724;
}

.status-badge.inactive {
  background: #f8d7da;
  color: #721c24;
}

.section-actions {
  display: flex;
  gap: 1rem;
  margin-top: 1.5rem;
  padding-top: 1rem;
  border-top: 1px solid #f0f0f0;
}

.btn {
  padding: 0.75rem 1.5rem;
  border-radius: 6px;
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1rem;
  font-weight: 500;
  transition: all 0.3s;
}

.btn-save {
  background: #27ae60;
  color: white;
}

.btn-save:hover:not(:disabled) {
  background: #229954;
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(39, 174, 96, 0.3);
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-cancel {
  background: #95a5a6;
  color: white;
}

.btn-cancel:hover {
  background: #7f8c8d;
}

.message {
  padding: 1rem 1.5rem;
  border-radius: 8px;
  margin-top: 1rem;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 1rem;
  animation: slideIn 0.3s ease;
}

.message.success {
  background: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.message.error {
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

.loading-state {
  text-align: center;
  padding: 3rem;
}

.spinner {
  width: 50px;
  height: 50px;
  border: 4px solid #f3f3f3;
  border-top: 4px solid #667eea;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 1rem;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (max-width: 768px) {
  .profile-grid {
    grid-template-columns: 1fr;
  }

  .profile-avatar-section {
    flex-direction: column;
    text-align: center;
  }

  .info-row {
    grid-template-columns: 1fr;
    gap: 0.25rem;
  }

  .section-actions {
    flex-direction: column;
  }
}
</style>
