<template>
  <Card class="sticky top-4">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-bold">Leaderboard</h2>
      <Button
        size="small"
        :loading="isLoading"
        @click="refresh"
        :disabled="isLoading"
      >
        Refresh
      </Button>
    </div>

    <div v-if="error" class="text-red-600 text-sm mb-4">
      {{ error }}
    </div>

    <div v-if="isLoading && entries.length === 0" class="space-y-2">
      <LoadingSpinner />
    </div>

    <div v-else class="space-y-2">
      <LeaderboardItem
        v-for="entry in entries"
        :key="entry.id"
        :entry="entry"
      />

      <div v-if="entries.length === 0" class="text-gray-500 text-center py-4">
        No results yet. Be the first!
      </div>
    </div>
  </Card>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useLeaderboardStore } from '@/stores/leaderboard';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import LeaderboardItem from './LeaderboardItem.vue';

const leaderboardStore = useLeaderboardStore();
const { entries, isLoading, error } = storeToRefs(leaderboardStore);

async function refresh() {
  await leaderboardStore.fetchLeaderboard();
}

onMounted(() => {
  refresh();
});
</script>
