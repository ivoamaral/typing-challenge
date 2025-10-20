export interface Result {
  id: number;
  wpm: number;
  accuracy: number;
  duration_ms: number;
  rank: number;
  percentile: number;
  created_at: string;
}

export interface ResultSubmission {
  passage_id: number;
  wpm: number;
  accuracy: number;
  duration_ms: number;
  keystrokes?: Keystroke[];
}

export interface Keystroke {
  key: string;
  t: number; // timestamp in milliseconds
  is_correct: boolean;
}
