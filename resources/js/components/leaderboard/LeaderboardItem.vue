<template>
  <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
    <div :class="rankBadgeClass" class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm">
      {{ entry.rank }}
    </div>

    <div class="flex-1 min-w-0">
      <div class="font-medium text-gray-900 truncate">
        {{ entry.user_name || 'Anonymous' }}
      </div>
      <div class="text-xs text-gray-500">
        {{ formatDate(entry.created_at) }}
      </div>
    </div>

    <div class="flex flex-col items-end gap-1 text-sm">
      <div class="font-bold text-primary-600">
        {{ entry.wpm }} WPM
      </div>
      <div class="text-xs text-gray-600">
        {{ entry.accuracy }}% acc
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { LeaderboardEntry } from '@/types/leaderboard';

interface Props {
  entry: LeaderboardEntry;
}

const props = defineProps<Props>();

const rankBadgeClass = computed(() => {
  switch (props.entry.rank) {
    case 1:
      return 'bg-yellow-400 text-yellow-900';
    case 2:
      return 'bg-gray-300 text-gray-900';
    case 3:
      return 'bg-orange-400 text-orange-900';
    default:
      return 'bg-primary-100 text-primary-700';
  }
});

function formatDate(dateString: string): string {
  const date = new Date(dateString);
  const now = new Date();
  const diffMs = now.getTime() - date.getTime();
  const diffMins = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMins < 1) return 'just now';
  if (diffMins < 60) return `${diffMins}m ago`;
  if (diffHours < 24) return `${diffHours}h ago`;
  if (diffDays < 7) return `${diffDays}d ago`;
  
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}
</script>
