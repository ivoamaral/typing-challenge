<template>
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Typing Area (2/3 on desktop) -->
    <div class="lg:col-span-2">
      <TypingArea />
    </div>

    <!-- Leaderboard Sidebar (1/3 on desktop, below on mobile) -->
    <div class="lg:col-span-1">
      <LeaderboardSidebar />
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import TypingArea from '@/components/typing/TypingArea.vue';
import LeaderboardSidebar from '@/components/leaderboard/LeaderboardSidebar.vue';
import { useTypingTestStore } from '@/stores/typingTest';
import { useLeaderboardStore } from '@/stores/leaderboard';

const typingStore = useTypingTestStore();
const leaderboardStore = useLeaderboardStore();

onMounted(async () => {
  await typingStore.loadPassage();
  await leaderboardStore.fetchLeaderboard();
});
</script>
