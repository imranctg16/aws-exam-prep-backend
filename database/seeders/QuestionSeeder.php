<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Question;
use App\Models\Topic;
use App\Services\QuestionTopicClassifier;

class QuestionSeeder extends Seeder
{
    public function run()
    {
        // Clear existing questions
        Question::truncate();
        
        // Import AWS SAA-C03 questions from processed data
        $this->importAWSQuestions();
    }

    private function importAWSQuestions()
    {
        $questionsFile = base_path('aws-questions-processed.json');
        
        if (!file_exists($questionsFile)) {
            $this->command->error('AWS questions file not found. Please run the PDF processing script first.');
            return;
        }

        $questions = json_decode(file_get_contents($questionsFile), true);
        $classifier = new QuestionTopicClassifier();
        $count = count($questions);
        
        $this->command->info("Importing {$count} AWS SAA-C03 questions...");
        
        $imported = 0;
        $errors = 0;
        
        foreach ($questions as $questionData) {
            try {
                // Ensure we have a valid topic_id
                if (!isset($questionData['topic_id']) || !$questionData['topic_id']) {
                    $topicId = $classifier->classifyQuestionToTopicId(
                        $questionData['question_text'] ?? '',
                        $questionData['options'] ?? [],
                        $questionData['explanation'] ?? ''
                    );
                    $questionData['topic_id'] = $topicId;
                }
                
                Question::create([
                    'topic_id' => $questionData['topic_id'],
                    'question_text' => $questionData['question_text'],
                    'options' => $questionData['options'],
                    'correct_answer' => $questionData['correct_answer'],
                    'explanation' => $questionData['explanation'] ?? '',
                    'difficulty' => $questionData['difficulty'] ?? 'Medium',
                    'tags' => $questionData['tags'] ?? [],
                    'is_active' => true
                ]);
                
                $imported++;
                
                if ($imported % 100 === 0) {
                    $this->command->info("Imported {$imported} questions...");
                }
                
            } catch (\Exception $e) {
                $errors++;
                $this->command->error("Error importing question: " . $e->getMessage());
            }
        }
        
        $this->command->info("Successfully imported {$imported} questions with {$errors} errors.");
    }
}