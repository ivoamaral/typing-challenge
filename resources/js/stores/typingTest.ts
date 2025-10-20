import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import type { Passage } from '@/types/passage';
import type { Result, ResultSubmission, Keystroke } from '@/types/result';
import type { TestState } from '@/types/typing';
import { apiService } from '@/services/api';

export const useTypingTestStore = defineStore('typingTest', () => {
  // State
  const passage = ref<Passage | null>(null);
  const userInput = ref('');
  const startTime = ref<number | null>(null);
  const endTime = ref<number | null>(null);
  const keystrokes = ref<Keystroke[]>([]);
  const testState = ref<TestState>('idle');
  const currentResult = ref<Result | null>(null);
  const isLoading = ref(false);
  const error = ref<string | null>(null);

  // Getters
  const duration = computed(() => {
    if (!startTime.value) return 0;
    const end = endTime.value || Date.now();
    return end - startTime.value;
  });

  const wpm = computed(() => {
    if (duration.value === 0) return 0;
    const minutes = duration.value / 60000;
    const words = userInput.value.length / 5; // Standard: 5 chars = 1 word
    return Math.round(words / minutes);
  });

  const accuracy = computed(() => {
    // If we have keystroke data, use it for more accurate calculation
    if (keystrokes.value.length > 0) {
      const correctKeys = keystrokes.value.filter(k => k.is_correct && k.key !== 'Backspace').length;
      const totalKeys = keystrokes.value.filter(k => k.key !== 'Backspace').length;
      
      if (totalKeys === 0) return 100;
      return Math.round((correctKeys / totalKeys) * 100);
    }
    
    // Fallback to string comparison if no keystroke data
    if (!passage.value || userInput.value.length === 0) return 100;
    
    const passageContent = passage.value.content;
    let correct = 0;
    
    for (let i = 0; i < userInput.value.length; i++) {
      if (i < passageContent.length && userInput.value[i] === passageContent[i]) {
        correct++;
      }
    }
    
    return Math.round((correct / userInput.value.length) * 100);
  });

  const progress = computed(() => {
    if (!passage.value) return 0;
    return Math.min((userInput.value.length / passage.value.char_count) * 100, 100);
  });

  const isComplete = computed(() => {
    return passage.value && userInput.value.length >= passage.value.char_count;
  });

  // Actions
  async function loadPassage() {
    isLoading.value = true;
    error.value = null;
    
    try {
      passage.value = await apiService.getRandomPassage();
      testState.value = 'ready';
    } catch (err) {
      error.value = 'Failed to load passage. Please try again.';
      console.error('Error loading passage:', err);
    } finally {
      isLoading.value = false;
    }
  }

  function startTyping() {
    if (testState.value === 'ready') {
      startTime.value = Date.now();
      testState.value = 'typing';
    }
  }

  function updateInput(input: string) {
    // Start timer on first character
    if (userInput.value.length === 0 && input.length > 0) {
      startTyping();
    }

    userInput.value = input;

    // Auto-submit when complete
    if (isComplete.value && testState.value === 'typing') {
      finishTest();
    }
  }

  function addKeystroke(key: string, isCorrect: boolean) {
    if (!startTime.value) return;
    
    keystrokes.value.push({
      key,
      t: Date.now() - startTime.value,
      is_correct: isCorrect,
    });
  }

  async function finishTest() {
    endTime.value = Date.now();
    testState.value = 'finished';

    if (!passage.value) return;

    isLoading.value = true;
    
    try {
      const submission: ResultSubmission = {
        passage_id: passage.value.id,
        wpm: wpm.value,
        accuracy: accuracy.value,
        duration_ms: duration.value,
        keystrokes: keystrokes.value.length > 20 ? keystrokes.value : undefined,
      };

      currentResult.value = await apiService.submitResult(submission);
    } catch (err) {
      error.value = 'Failed to submit result. Please try again.';
      console.error('Error submitting result:', err);
    } finally {
      isLoading.value = false;
    }
  }

  function reset() {
    passage.value = null;
    userInput.value = '';
    startTime.value = null;
    endTime.value = null;
    keystrokes.value = [];
    testState.value = 'idle';
    currentResult.value = null;
    error.value = null;
  }

  return {
    // State
    passage,
    userInput,
    startTime,
    endTime,
    keystrokes,
    testState,
    currentResult,
    isLoading,
    error,
    
    // Getters
    duration,
    wpm,
    accuracy,
    progress,
    isComplete,
    
    // Actions
    loadPassage,
    startTyping,
    updateInput,
    addKeystroke,
    finishTest,
    reset,
  };
});
