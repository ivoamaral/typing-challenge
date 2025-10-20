export type TestState = 'idle' | 'ready' | 'typing' | 'finished';

export interface CharacterState {
  char: string;
  status: 'pending' | 'correct' | 'incorrect';
  typedChar?: string;
}
