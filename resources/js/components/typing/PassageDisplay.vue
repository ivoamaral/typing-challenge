<template>
  <div class="font-mono text-lg leading-relaxed select-none whitespace-pre-wrap">
    <span
      v-for="(char, index) in characters"
      :key="index"
      :class="getCharClass(index)"
    >{{ char }}</span>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  passage: string;
  userInput: string;
}

const props = defineProps<Props>();

const characters = computed(() => props.passage.split(''));

function getCharClass(index: number): string {
  const userChar = props.userInput[index];
  const passageChar = props.passage[index];
  
  if (index >= props.userInput.length) {
    // Not yet typed
    return 'char-pending';
  } else if (userChar === passageChar) {
    // Correct
    return 'char-correct';
  } else {
    // Incorrect
    return 'char-incorrect';
  }
}
</script>

<style scoped>
.char-pending {
  color: rgb(156 163 175);
}

.char-correct {
  color: rgb(22 163 74);
  background-color: rgb(240 253 244);
  padding-left: 0.125rem;
  padding-right: 0.125rem;
}

.char-incorrect {
  color: rgb(220 38 38);
  background-color: rgb(254 242 242);
  text-decoration: underline;
  text-decoration-thickness: 2px;
  padding-left: 0.125rem;
  padding-right: 0.125rem;
}
</style>
