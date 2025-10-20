<template>
  <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
    <div class="flex-1 min-w-0">
      <div class="font-medium text-gray-900 truncate">
        {{ 'Anonymous' }}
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
import type { LeaderboardEntry } from '@/types/leaderboard';

interface Props {
  entry: LeaderboardEntry;
}

defineProps<Props>();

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
