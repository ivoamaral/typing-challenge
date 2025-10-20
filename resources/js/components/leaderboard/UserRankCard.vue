<template>
  <Card class="bg-primary-50 border-primary-200">
    <div class="text-center">
      <div class="text-sm text-primary-700 font-medium mb-1">Your Rank</div>
      <div class="text-4xl font-bold text-primary-900 mb-2">
        #{{ rank }}
      </div>
      <div class="text-xs text-primary-600">
        Top {{ percentile }}%
      </div>
    </div>

    <div class="mt-4 pt-4 border-t border-primary-200 grid grid-cols-2 gap-4">
      <div class="text-center">
        <div class="text-2xl font-bold text-primary-900">{{ wpm }}</div>
        <div class="text-xs text-primary-600">WPM</div>
      </div>
      <div class="text-center">
        <div class="text-2xl font-bold text-primary-900">{{ accuracy }}%</div>
        <div class="text-xs text-primary-600">Accuracy</div>
      </div>
    </div>
  </Card>
</template>

<script setup lang="ts">
import Card from '@/components/ui/Card.vue';

interface Props {
  rank: number;
  percentile: number;
  wpm: number;
  accuracy: number;
}

defineProps<Props>();
</script>
