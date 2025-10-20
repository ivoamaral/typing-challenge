<template>
  <div class="min-h-screen bg-gradient-to-br from-indigo-50 to-purple-50">
    <div class="container mx-auto px-4 py-8">
      <!-- Header -->
      <header class="text-center mb-12">
        <h1 class="text-5xl font-bold text-gray-800 mb-2">
          ⚡ Typing Speed Test
        </h1>
        <p class="text-xl text-gray-600">Test your typing speed and accuracy</p>
      </header>

      <!-- Main Content -->
      <HomeView />
    </div>
  </div>
</template>

<script setup lang="ts">
import HomeView from './views/HomeView.vue';
</script>
