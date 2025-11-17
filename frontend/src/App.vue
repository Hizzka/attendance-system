<template>
  <div class="app-wrapper">
    <RouterView />
    <Footer />
  </div>
</template>

<script setup>
import Footer from './components/Footer.vue'
</script>

<style>
/* App-level styles can go here if needed */
#app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.app-wrapper {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}
</style>
