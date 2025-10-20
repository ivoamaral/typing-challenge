# ⚡ Typing Challenge

A modern typing speed test application built with Laravel 11 and Vue 3 + TypeScript. Test your typing speed, track accuracy, and compete on the global leaderboard.

## ✨ Features

- **Real-time Typing Test**: Type passages and see your WPM and accuracy update in real-time
- **Character-by-Character Validation**: Visual feedback for correct/incorrect characters
- **Anti-Cheat System**: Detects paste attempts and suspicious typing patterns
- **Global Leaderboard**: Top 20 rankings with user statistics
- **Personal Rankings**: See your rank and percentile after each test
- **Responsive Design**: Works seamlessly on desktop and mobile
- **Modern Tech Stack**: Laravel 11, Vue 3 Composition API, TypeScript, Tailwind CSS

## 🛠️ Tech Stack

### Backend
- **Laravel 11**: PHP framework with RESTful API
- **SQLite**: Lightweight database
- **PHPUnit**: Testing framework (94 tests, 303 assertions ✅)

### Frontend
- **Vue 3**: Progressive JavaScript framework with Composition API
- **TypeScript**: Type-safe development
- **Pinia**: State management
- **Vite**: Fast build tool
- **Tailwind CSS**: Utility-first CSS framework
- **Axios**: HTTP client

## 📋 Requirements

- PHP >= 8.2
- Composer
- Node.js >= 18
- npm

## 🚀 Installation

1. **Clone the repository**
```bash
git clone <repository-url>
cd typing-challenge
```

2. **Install PHP dependencies**
```bash
composer install
```

3. **Install JavaScript dependencies**
```bash
npm install
```

4. **Environment setup**
```bash
cp .env.example .env
php artisan key:generate
```

5. **Database setup**
```bash
php artisan migrate
php artisan db:seed
```

## 🎮 Running the Application

You need to run **two servers** simultaneously:

### Terminal 1 - Laravel Server
```bash
php artisan serve
```
Server will run at: http://127.0.0.1:8000

### Terminal 2 - Vite Dev Server
```bash
npm run dev
```
Vite will run at: http://localhost:5173

**Access the app**: Open http://127.0.0.1:8000 in your browser

## 🧪 Testing

Run the backend test suite:
```bash
php artisan test
```

Expected output:
```
PASS  Tests\Unit\AntiCheatServiceTest
PASS  Tests\Unit\RankingServiceTest
...

Tests:    94 passed (303 assertions)
Duration: 2.45s
```

## 📁 Project Structure

```
typing-challenge/
├── app/
│   ├── DTOs/                  # Data Transfer Objects
│   ├── Http/
│   │   ├── Controllers/       # API Controllers
│   │   └── Requests/          # Form Requests
│   ├── Models/                # Eloquent Models
│   └── Services/              # Business Logic
│       ├── AntiCheatService.php
│       ├── RankingService.php
│       └── ResultService.php
├── resources/
│   ├── css/
│   │   └── app.css           # Tailwind CSS
│   ├── js/
│   │   ├── types/            # TypeScript interfaces
│   │   ├── services/         # API client
│   │   ├── stores/           # Pinia stores
│   │   ├── components/       # Vue components
│   │   │   ├── ui/          # Base UI components
│   │   │   ├── typing/      # Typing test components
│   │   │   └── leaderboard/ # Leaderboard components
│   │   └── views/           # Page views
│   └── views/
│       └── app.blade.php    # Main layout
├── routes/
│   ├── api.php              # API routes
│   └── web.php              # Web routes (SPA)
└── tests/
    ├── Feature/             # Feature tests
    └── Unit/                # Unit tests
```

## 🎯 API Endpoints

### Get Random Passage
```http
GET /api/passages/random
```
Returns a random text passage for typing.

### Submit Result
```http
POST /api/results
Content-Type: application/json

{
  "passage_id": 1,
  "wpm": 75,
  "accuracy": 98.5,
  "time_taken": 60,
  "keystrokes": [
    {"key": "h", "t": 1000, "is_correct": true},
    ...
  ]
}
```
Returns user rank, percentile, and result details.

**Anti-cheat validation includes**:
- Minimum typing time
- Suspicious WPM (>200)
- Missing keystroke data
- Accuracy/keystroke mismatch

### Get Leaderboard
```http
GET /api/leaderboard
```
Returns top 20 results with rankings.

## 🎨 Features in Detail

### Typing Test
- Real-time WPM calculation
- Live accuracy tracking
- Progress bar with percentage
- Visual character validation (green = correct, red = incorrect)
- Paste prevention
- Keystroke timing recording

### Leaderboard
- Top 20 global rankings
- Medal badges for top 3 (🥇🥈🥉)
- User stats (WPM, accuracy)
- Relative timestamps
- Auto-refresh capability

### User Rank Display
- Personal rank card
- Percentile calculation
- Detailed statistics

## 🔒 Anti-Cheat System

The application includes sophisticated anti-cheat detection:

1. **Paste Detection**: Prevents pasting text
2. **Keystroke Analysis**: Records timing for each key
3. **Speed Validation**: Flags WPM > 200 as suspicious
4. **Time Validation**: Minimum typing time enforcement
5. **Accuracy Correlation**: Validates keystroke data matches accuracy

## 🌐 Rate Limiting

API endpoints are protected with rate limiting:
- **60 requests per minute** per IP address
- Applies to all API routes