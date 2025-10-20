<template>
  <Card>
    <!-- Loading State -->
    <LoadingSpinner v-if="store.isLoading" />

    <!-- Error State -->
    <div v-else-if="store.error" class="text-center py-8">
      <p class="text-red-600 mb-4">{{ store.error }}</p>
      <Button @click="store.loadPassage()">Try Again</Button>
    </div>

    <!-- Typing Test -->
    <div v-else-if="store.passage">
      <!-- Stats Bar -->
      <div class="flex justify-between items-center mb-6 pb-4 border-b">
        <div class="text-center">
          <p class="text-sm text-gray-600">WPM</p>
          <p class="text-3xl font-bold text-primary-600">{{ store.wpm }}</p>
        </div>
        <div class="text-center">
          <p class="text-sm text-gray-600">Accuracy</p>
          <p class="text-3xl font-bold" :class="store.accuracy >= 95 ? 'text-green-600' : store.accuracy >= 80 ? 'text-yellow-600' : 'text-red-600'">
            {{ store.accuracy }}%
          </p>
        </div>
        <div class="text-center">
          <p class="text-sm text-gray-600">Progress</p>
          <p class="text-3xl font-bold text-blue-600">{{ Math.round(store.progress) }}%</p>
        </div>
      </div>

      <!-- Progress Bar -->
      <div class="w-full bg-gray-200 rounded-full h-2 mb-6">
        <div 
          class="bg-primary-600 h-2 rounded-full transition-all duration-300"
          :style="{ width: `${store.progress}%` }"
        ></div>
      </div>

      <!-- Passage Title -->
      <h2 class="text-xl font-semibold text-gray-800 mb-4">
        {{ store.passage.title }}
      </h2>

      <!-- Passage Display -->
      <div class="mb-6 p-4 bg-gray-50 rounded-lg">
        <PassageDisplay 
          :passage="store.passage.content"
          :userInput="store.userInput"
        />
      </div>

      <!-- Input Area -->
      <textarea
        v-if="store.testState !== 'finished'"
        ref="inputRef"
        v-model="userInput"
        @input="handleInput"
        @keydown="handleKeyDown"
        @paste="handlePaste"
        class="w-full p-4 border-2 border-gray-300 rounded-lg focus:border-primary-500 focus:outline-none font-mono text-lg"
        :class="{ 'border-green-500': store.isComplete }"
        placeholder="Start typing here..."
        :disabled="store.testState === 'finished'"
        rows="4"
      ></textarea>

      <!-- Result Display -->
      <div v-if="store.testState === 'finished' && store.currentResult" class="space-y-4">
        <div class="bg-gradient-to-r from-green-50 to-blue-50 p-6 rounded-lg">
          <h3 class="text-2xl font-bold text-center mb-4">🎉 Test Complete!</h3>
          
          <div class="grid grid-cols-2 gap-4">
            <div class="text-center">
              <p class="text-sm text-gray-600">Your Rank</p>
              <p class="text-4xl font-bold text-primary-600">#{{ store.currentResult.rank }}</p>
            </div>
            <div class="text-center">
              <p class="text-sm text-gray-600">Percentile</p>
              <p class="text-4xl font-bold text-green-600">{{ store.currentResult.percentile }}%</p>
            </div>
          </div>

          <div class="mt-4 grid grid-cols-3 gap-4">
            <div class="text-center">
              <p class="text-sm text-gray-600">WPM</p>
              <p class="text-2xl font-bold">{{ store.currentResult.wpm }}</p>
            </div>
            <div class="text-center">
              <p class="text-sm text-gray-600">Accuracy</p>
              <p class="text-2xl font-bold">{{ store.currentResult.accuracy }}%</p>
            </div>
            <div class="text-center">
              <p class="text-sm text-gray-600">Time</p>
              <p class="text-2xl font-bold">{{ Math.round(store.currentResult.duration_ms / 1000) }}s</p>
            </div>
          </div>
        </div>

        <Button @click="handleTryAgain" class="w-full">
          Try Again
        </Button>
      </div>
    </div>
  </Card>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { useTypingTestStore } from '@/stores/typingTest';
import Card from '@/components/ui/Card.vue';
import Button from '@/components/ui/Button.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PassageDisplay from './PassageDisplay.vue';
import { useLeaderboardStore } from '@/stores/leaderboard';

const store = useTypingTestStore();
const leaderboardStore = useLeaderboardStore();
const inputRef = ref<HTMLTextAreaElement | null>(null);
const userInput = ref('');

function handleInput() {
  store.updateInput(userInput.value);
}

function handleKeyDown(event: KeyboardEvent) {
  // Prevent paste
  if (event.ctrlKey && event.key === 'v') {
    event.preventDefault();
    alert('Pasting is not allowed! 🚫');
    return;
  }

  // Record keystroke for anti-cheat
  if (event.key.length === 1 || event.key === 'Backspace' || event.key === ' ') {
    // Check if the key is correct
    const currentPosition = userInput.value.length;
    const expectedChar = store.passage?.content[currentPosition];
    const isCorrect = event.key === expectedChar;
    
    store.addKeystroke(event.key, isCorrect);
  }
}

function handlePaste(event: ClipboardEvent) {
  event.preventDefault();
  alert('Pasting is not allowed! 🚫');
}

async function handleTryAgain() {
  store.reset();
  userInput.value = '';
  await store.loadPassage();
  await leaderboardStore.fetchLeaderboard();
  
  // Focus input
  setTimeout(() => {
    inputRef.value?.focus();
  }, 100);
}

// Watch for test completion
watch(() => store.testState, (newState) => {
  if (newState === 'finished') {
    leaderboardStore.fetchLeaderboard();
  }
});
</script>
