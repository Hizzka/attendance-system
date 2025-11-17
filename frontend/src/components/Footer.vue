<template>
  <footer class="app-footer">
    <div class="footer-content">
      <p>&copy; {{ currentYear }} Attendance System. Developed by <strong>Jobai Damba</strong></p>
    </div>
  </footer>
</template>

<script setup>
import { computed } from 'vue'

const currentYear = computed(() => new Date().getFullYear())
</script>

<style scoped>
.app-footer {
  background: #f3f4f6;
  color: #374151;
  padding: 20px 0;
  margin-top: auto;
  border-top: 1px solid #e5e7eb;
}

.footer-content {
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 24px;
  text-align: center;
}

.footer-content p {
  margin: 0;
  font-size: 14px;
  color: #6b7280;
}

.footer-content strong {
  color: #374151;
  font-weight: 600;
}
</style>
