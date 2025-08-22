# AWS Exam Prep - Backend API

![Laravel](https://img.shields.io/badge/Laravel-8.x-red) ![PHP](https://img.shields.io/badge/PHP-8.0+-blue) ![MongoDB](https://img.shields.io/badge/MongoDB-7.0-green) ![Docker](https://img.shields.io/badge/Docker-Ready-blue)

Laravel backend API for the AWS Solutions Architect Associate (SAA-C03) exam preparation application.

## 🚀 Quick Start

### Using Docker (Recommended)
```bash
# Start all services
docker-compose up -d

# Install dependencies
docker exec aws_exam_laravel composer install

# Generate application key
docker exec aws_exam_laravel php artisan key:generate

# Import AWS questions
docker exec aws_exam_laravel php artisan aws:import-organized-questions /var/www/html/aws_saa_questions_corrected.json
```

### Manual Setup
```bash
# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure MongoDB connection in .env
MONGODB_HOST=localhost
MONGODB_PORT=27017
MONGODB_DATABASE=aws_exam_prep

# Start the server
php artisan serve --port=8000
```

## 📚 API Endpoints

### Authentication
```http
POST /api/login
POST /api/logout
GET  /api/user
```

### Topics
```http
GET /api/topics                    # Get all topics
GET /api/topics/{id}              # Get specific topic
GET /api/topics/{slug}/questions  # Get questions by topic
```

### Questions
```http
GET /api/questions                # Get all questions (paginated)
GET /api/questions/{id}           # Get specific question
```

### Quizzes
```http
GET  /api/quiz/random             # Generate random quiz
GET  /api/quiz/mock-exam          # Generate mock exam
GET  /api/quiz/topic-based        # Generate topic-based quiz
POST /api/quiz                    # Submit quiz results
GET  /api/quiz/{id}/results       # Get quiz results
```

### Notes
```http
GET  /api/topics/{slug}/notes     # Get notes by topic
POST /api/topics/{slug}/notes     # Create note for topic
GET  /api/notes                   # Get all user notes
```

## 🗄️ Database Models

### Topics
```php
{
    "_id": "ObjectId",
    "name": "EC2 Fundamentals",
    "slug": "ec2-fundamentals", 
    "description": "Elastic Compute Cloud basics",
    "icon": "EC2",
    "order": 1,
    "is_active": true
}
```

### Questions
```php
{
    "_id": "ObjectId",
    "topic_id": "ObjectId",
    "question_text": "Which AWS service...",
    "options": ["Option A", "Option B", "Option C", "Option D"],
    "correct_answer": 0,
    "explanation": "The correct answer is...",
    "difficulty": "Medium",
    "tags": ["ec2", "compute"],
    "is_active": true
}
```

### Quizzes
```php
{
    "_id": "ObjectId",
    "user_id": "ObjectId", 
    "type": "random",
    "topic_id": "ObjectId|null",
    "questions": [/* question objects */],
    "user_answers": {"question_id": answer_index},
    "score": 85,
    "time_taken": 1800,
    "completed_at": "2023-12-01T10:00:00Z"
}
```

## 🛠️ Custom Artisan Commands

```bash
# Import AWS questions from JSON
php artisan aws:import-organized-questions {file_path}

# Import topics and questions from JSON
php artisan questions:import {file_path}

# Clear application cache
php artisan cache:clear
```

## 🔧 Configuration

### Environment Variables
```env
# Application
APP_NAME="AWS Exam Prep"
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://localhost:8000

# MongoDB Database
MONGODB_HOST=aws_exam_mongodb
MONGODB_PORT=27017
MONGODB_DATABASE=aws_exam_prep

# CORS Settings
SANCTUM_STATEFUL_DOMAINS=localhost:3000
SESSION_DOMAIN=localhost
```

### MongoDB Connection
The application uses Laravel MongoDB package for database operations:
```php
// config/database.php
'mongodb' => [
    'driver' => 'mongodb',
    'host' => env('MONGODB_HOST', 'localhost'),
    'port' => env('MONGODB_PORT', 27017),
    'database' => env('MONGODB_DATABASE', 'aws_exam_prep'),
    'options' => [
        'database' => env('MONGODB_DATABASE', 'aws_exam_prep'),
    ],
],
```

## 🚦 Testing

```bash
# Run feature tests
php artisan test

# Run specific test
php artisan test --filter QuizTest

# Run with coverage
php artisan test --coverage
```

## 📊 Performance

### Database Optimization
- Indexed fields: `slug`, `topic_id`, `is_active`
- Pagination for large datasets
- Efficient aggregation queries for statistics

### Caching Strategy
- Route caching: `php artisan route:cache`
- Config caching: `php artisan config:cache`
- View caching: `php artisan view:cache`

## 🔒 Security Features

- **Laravel Sanctum**: Token-based API authentication
- **Input Validation**: Comprehensive request validation
- **CORS Protection**: Configured for frontend domain
- **Rate Limiting**: API throttling for protection
- **XSS Protection**: Built-in Laravel security features

## 🐛 Debugging

```bash
# View logs
docker exec aws_exam_laravel tail -f /var/www/html/storage/logs/laravel.log

# Check database connection
docker exec aws_exam_laravel php artisan tinker
>>> DB::connection('mongodb')->getMongoDB()->listCollections();

# Verify questions count
docker exec aws_exam_laravel php artisan tinker
>>> App\Models\Question::count();
```

## 📁 Key Directories

```
backend/
├── app/
│   ├── Console/Commands/     # Custom Artisan commands
│   ├── Http/Controllers/     # API controllers
│   ├── Models/               # Eloquent models
│   └── Services/             # Business logic
├── config/                   # Configuration files
├── database/                 # Migrations and seeders
├── routes/api.php           # API routes
└── storage/logs/            # Application logs
```

## 🤝 Contributing

1. Follow PSR-12 coding standards
2. Write comprehensive tests for new features
3. Update API documentation for new endpoints
4. Use meaningful commit messages

## 📞 Support

For backend-specific issues:
- Check Laravel logs: `storage/logs/laravel.log`
- Verify MongoDB connection
- Ensure all required environment variables are set
- Check Docker container status: `docker-compose ps`

---

Built with ❤️ using Laravel and MongoDB