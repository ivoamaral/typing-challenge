import { defineStore } from 'pinia';
import { ref } from 'vue';
import type { LeaderboardEntry } from '@/types/leaderboard';
import { apiService } from '@/services/api';

export const useLeaderboardStore = defineStore('leaderboard', () => {
  // State
  const entries = ref<LeaderboardEntry[]>([]);
  const isLoading = ref(false);
  const error = ref<string | null>(null);
  const limit = ref(20);

  // Actions
  async function fetchLeaderboard(customLimit?: number) {
    isLoading.value = true;
    error.value = null;
    
    try {
      const fetchLimit = customLimit || limit.value;
      entries.value = await apiService.getLeaderboard(fetchLimit);
    } catch (err) {
      error.value = 'Failed to load leaderboard. Please try again.';
      console.error('Error loading leaderboard:', err);
    } finally {
      isLoading.value = false;
    }
  }

  function setLimit(newLimit: number) {
    limit.value = newLimit;
  }

  return {
    // State
    entries,
    isLoading,
    error,
    limit,
    
    // Actions
    fetchLeaderboard,
    setLimit,
  };
});
