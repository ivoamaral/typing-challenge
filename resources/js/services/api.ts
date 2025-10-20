import axios, { AxiosInstance } from 'axios';
import type { Passage } from '@/types/passage';
import type { Result, ResultSubmission } from '@/types/result';
import type { LeaderboardEntry } from '@/types/leaderboard';

class ApiService {
  private client: AxiosInstance;

  constructor() {
    this.client = axios.create({
      baseURL: '/api',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
    });
  }

  // Passages
  async getRandomPassage(): Promise<Passage> {
    const { data } = await this.client.get<Passage>('/passages/random');
    return data;
  }

  // Results
  async submitResult(submission: ResultSubmission): Promise<Result> {
    const { data } = await this.client.post<Result>('/results', submission);
    return data;
  }

  // Leaderboard
  async getLeaderboard(limit: number = 20): Promise<LeaderboardEntry[]> {
    const { data} = await this.client.get<LeaderboardEntry[]>('/leaderboard', {
      params: { limit },
    });
    return data;
  }
}

export const apiService = new ApiService();
