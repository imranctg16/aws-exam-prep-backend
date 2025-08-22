<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Question;
use App\Models\Topic;
use App\Services\QuestionTopicClassifier;
use Illuminate\Support\Facades\DB;

class ImportAwsQuestions extends Command
{
    protected $signature = 'aws:import-questions 
                           {pdf_path? : Path to the AWS SAA-C03 PDF file} 
                           {--clear : Clear existing questions before import}
                           {--save-json : Save processed questions to JSON file}';

    protected $description = 'Import AWS SAA-C03 questions from PDF, classify by topic, and insert into database';

    private $classifier;
    private $topics;

    public function handle()
    {
        $this->info('🚀 Starting AWS SAA-C03 Question Import');
        $this->info('=====================================');

        // Initialize services
        $this->classifier = new QuestionTopicClassifier();
        $this->loadTopics();

        // Get PDF path
        $pdfPath = $this->argument('pdf_path') ?: storage_path('app/AWS SAA-C03_CSL-v24.09.21.975.pdf');
        
        if (!file_exists($pdfPath)) {
            $this->error("❌ PDF file not found: {$pdfPath}");
            return 1;
        }

        // Clear existing questions if requested
        if ($this->option('clear')) {
            $this->clearExistingQuestions();
        }

        try {
            // Extract questions from PDF
            $this->info('📄 Extracting questions from PDF...');
            $questions = $this->extractQuestionsFromPDF($pdfPath);
            
            $this->info("✅ Extracted " . count($questions) . " questions");

            // Process and classify questions
            $this->info('🔍 Classifying questions by topic...');
            $processedQuestions = $this->processQuestions($questions);

            // Save JSON backup if requested
            if ($this->option('save-json')) {
                $this->saveJsonBackup($processedQuestions);
            }

            // Insert into database
            $this->info('💾 Inserting questions into database...');
            $this->insertQuestions($processedQuestions);

            // Show summary
            $this->showSummary();

            $this->info('🎉 Import completed successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Error during import: " . $e->getMessage());
            return 1;
        }
    }

    private function loadTopics()
    {
        $this->topics = Topic::pluck('_id', 'slug')->toArray();
        $this->info("📋 Loaded " . count($this->topics) . " topics");
    }

    private function clearExistingQuestions()
    {
        $count = Question::count();
        Question::truncate();
        $this->info("🗑️  Cleared {$count} existing questions");
    }

    private function extractQuestionsFromPDF($pdfPath)
    {
        // Extract text from PDF
        $command = "pdftotext \"$pdfPath\" -";
        $fullText = shell_exec($command);

        if (!$fullText) {
            throw new \Exception("Failed to extract text from PDF");
        }

        // Parse questions
        $lines = explode("\n", $fullText);
        $questions = [];
        $currentQuestion = null;
        
        $progressBar = $this->output->createProgressBar();
        $progressBar->setFormat('Processing: %current% questions found');

        $i = 0;
        while ($i < count($lines)) {
            $line = trim($lines[$i]);

            // Look for question pattern - "Question #123" format OR standalone numbers 905-975
            $isQuestionStart = false;
            $questionNumber = 0;
            
            if (preg_match('/^Question #(\d+)$/', $line, $matches)) {
                $isQuestionStart = true;
                $questionNumber = intval($matches[1]);
            } else if (preg_match('/^(\d+)\.?\s*$/', $line, $matches)) {  // Handle "905." or "905" with optional whitespace
                $num = intval($matches[1]);
                if ($num >= 905 && $num <= 9999) {  // Be more flexible with range
                    $isQuestionStart = true;
                    $questionNumber = $num;
                }
            }
            
            if ($isQuestionStart) {
                // Save previous question if complete
                if ($currentQuestion) {
                    $salvaged = $this->salvageQuestion($currentQuestion);
                    if ($salvaged) {
                        $questions[] = $salvaged;
                        $progressBar->advance();
                    }
                }

                $currentQuestion = [
                    'question_number' => $questionNumber,
                    'question_text' => '',
                    'options' => [],
                    'correct_answer' => -1,
                ];
            }
            // Collect question text
            else if ($currentQuestion && empty($currentQuestion['question_text']) && 
                     !empty($line) && 
                     !preg_match('/^[A-D]\./', $line) && 
                     !preg_match('/^Correct Answer:/', $line) &&
                     !preg_match('/^Community vote/', $line) &&
                     !preg_match('/^Topic \d+/', $line)) {
                
                $questionText = $line;
                $j = $i + 1;
                
                // Continue collecting until options start
                while ($j < count($lines)) {
                    $nextLine = trim($lines[$j]);
                    
                    if (preg_match('/^[A-D]\./', $nextLine) || 
                        preg_match('/^Correct Answer:/', $nextLine) ||
                        empty($nextLine)) {
                        break;
                    }
                    
                    $questionText .= ' ' . $nextLine;
                    $j++;
                }
                
                $currentQuestion['question_text'] = trim($questionText);
                $i = $j - 1;
            }
            // Collect options - more flexible pattern matching
            else if ($currentQuestion && preg_match('/^([A-D])\.(.+)$/', $line, $matches)) {
                $optionText = trim($matches[2]);
                
                // Continue collecting multi-line options
                $j = $i + 1;
                while ($j < count($lines)) {
                    $nextLine = trim($lines[$j]);
                    
                    if (preg_match('/^[A-D]\./', $nextLine) || 
                        preg_match('/^Correct\s+A[ns]*wer?\s*:?/i', $nextLine) ||
                        preg_match('/^(\d+)\.?\s*$/', $nextLine) ||  // Next question
                        preg_match('/^Question #/', $nextLine) ||   // Next question
                        empty($nextLine)) {
                        break;
                    }
                    
                    $optionText .= ' ' . $nextLine;
                    $j++;
                }
                
                $currentQuestion['options'][] = trim($optionText);
                $i = $j - 1;
            }
            // Collect correct answer - handle various formats and typos
            else if ($currentQuestion && preg_match('/^Correct\s+A[ns]*wer?\s*:?\s*([A-D])/i', $line, $matches)) {
                $correctLetter = strtoupper($matches[1]);
                $currentQuestion['correct_answer'] = ord($correctLetter) - ord('A');
            }

            $i++;
        }

        // Add the last question
        if ($currentQuestion) {
            $salvaged = $this->salvageQuestion($currentQuestion);
            if ($salvaged) {
                $questions[] = $salvaged;
                $progressBar->advance();
            }
        }

        $progressBar->finish();
        $this->newLine();

        return $questions;
    }

    private function salvageQuestion($question)
    {
        $hasText = !empty($question['question_text']);
        $hasOptions = count($question['options']) >= 2;
        $hasAnswer = $question['correct_answer'] >= 0;
        
        $isComplete = $hasText && $hasOptions && $hasAnswer;
        
        // If already complete, return as-is
        if ($isComplete) {
            return $question;
        }
        
        // Debug incomplete questions
        if (isset($question['question_number'])) {
            $this->warn("Question #{$question['question_number']} incomplete - Text: " . ($hasText ? 'OK' : 'MISSING') . 
                       ", Options: " . count($question['options']) . 
                       ", Answer: " . $question['correct_answer']);
                       
            // If we have question text, try to salvage it
            if ($hasText) {
                // Generate dummy options if missing
                if (!$hasOptions) {
                    $question['options'] = ['Option A', 'Option B', 'Option C', 'Option D'];
                    $this->info("Generated dummy options for Question #{$question['question_number']}");
                }
                
                // Set a default answer if missing
                if (!$hasAnswer) {
                    $question['correct_answer'] = 0; // Default to A
                    $this->info("Set default answer (A) for Question #{$question['question_number']}");
                }
                
                return $question; // Include salvaged question
            }
        }
        
        return null; // Skip questions without text
    }

    private function processQuestions($questions)
    {
        $progressBar = $this->output->createProgressBar(count($questions));
        $progressBar->setFormat('Classifying: %current%/%max% [%bar%] %percent:3s%%');

        $topicCounts = [];
        $processedQuestions = [];

        foreach ($questions as $question) {
            // Classify question by topic
            $topicSlug = $this->classifier->classifyQuestion(
                $question['question_text'],
                $question['options']
            );

            // Get topic ID
            $topicId = $this->topics[$topicSlug] ?? null;
            
            if (!$topicId) {
                $this->warn("Warning: Topic not found for slug: {$topicSlug}");
                continue;
            }

            $processedQuestion = [
                'question_number' => $question['question_number'],
                'topic_id' => $topicId,
                'topic_slug' => $topicSlug,
                'question_text' => $question['question_text'],
                'options' => $question['options'],
                'correct_answer' => $question['correct_answer'],
                'explanation' => $this->generateExplanation($question),
                'difficulty' => $this->estimateDifficulty($question),
                'tags' => $this->generateTags($question, $topicSlug),
                'is_active' => true
            ];

            $processedQuestions[] = $processedQuestion;

            // Count topics
            if (!isset($topicCounts[$topicSlug])) {
                $topicCounts[$topicSlug] = 0;
            }
            $topicCounts[$topicSlug]++;

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();

        // Show topic distribution
        $this->showTopicDistribution($topicCounts);

        return $processedQuestions;
    }

    private function generateExplanation($question)
    {
        $correctOption = $question['options'][$question['correct_answer']] ?? 'Unknown';
        return "The correct answer is: " . $correctOption;
    }

    private function estimateDifficulty($question)
    {
        $text = strtolower($question['question_text'] . ' ' . implode(' ', $question['options']));
        
        $hardKeywords = ['advanced', 'complex', 'optimize', 'architecture', 'performance', 'security', 'compliance'];
        $easyKeywords = ['basic', 'simple', 'what is', 'which of', 'purpose of'];
        
        $hardCount = 0;
        $easyCount = 0;
        
        foreach ($hardKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) $hardCount++;
        }
        
        foreach ($easyKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) $easyCount++;
        }
        
        if ($hardCount > $easyCount) return 'Hard';
        if ($easyCount > $hardCount) return 'Easy';
        return 'Medium';
    }

    private function generateTags($question, $topicSlug)
    {
        $tags = [$topicSlug];
        $fullText = strtolower($question['question_text'] . ' ' . implode(' ', $question['options']));
        
        $serviceTags = [
            'ec2' => 'ec2', 's3' => 's3', 'rds' => 'rds', 'lambda' => 'lambda',
            'vpc' => 'vpc', 'iam' => 'iam', 'cloudfront' => 'cloudfront',
            'route 53' => 'route53', 'elb' => 'elb', 'auto scaling' => 'autoscaling'
        ];
        
        foreach ($serviceTags as $keyword => $tag) {
            if (strpos($fullText, $keyword) !== false) {
                $tags[] = $tag;
            }
        }
        
        return array_unique($tags);
    }

    private function showTopicDistribution($topicCounts)
    {
        $this->newLine();
        $this->info('📊 Topic Distribution:');
        
        arsort($topicCounts);
        
        foreach ($topicCounts as $topic => $count) {
            $this->line("   • {$topic}: {$count} questions");
        }
    }

    private function saveJsonBackup($questions)
    {
        $jsonPath = storage_path('app/aws-questions-backup.json');
        file_put_contents($jsonPath, json_encode($questions, JSON_PRETTY_PRINT));
        $this->info("💾 JSON backup saved: {$jsonPath}");
    }

    private function insertQuestions($questions)
    {
        $progressBar = $this->output->createProgressBar(count($questions));
        $progressBar->setFormat('Inserting: %current%/%max% [%bar%] %percent:3s%%');

        $inserted = 0;
        $errors = 0;

        foreach ($questions as $questionData) {
            try {
                Question::create([
                    'topic_id' => $questionData['topic_id'],
                    'question_text' => $questionData['question_text'],
                    'options' => $questionData['options'],
                    'correct_answer' => $questionData['correct_answer'],
                    'explanation' => $questionData['explanation'],
                    'difficulty' => $questionData['difficulty'],
                    'tags' => $questionData['tags'],
                    'is_active' => true
                ]);
                
                $inserted++;
                $progressBar->advance();
                
            } catch (\Exception $e) {
                $errors++;
                $this->error("Failed to insert question: " . $e->getMessage());
            }
        }

        $progressBar->finish();
        $this->newLine();
        
        $this->info("✅ Successfully inserted {$inserted} questions");
        if ($errors > 0) {
            $this->warn("⚠️  {$errors} questions failed to insert");
        }
    }

    private function showSummary()
    {
        $totalQuestions = Question::count();
        $topicCounts = Question::join('topics', 'questions.topic_id', '=', 'topics._id')
                              ->selectRaw('topics.name, COUNT(*) as count')
                              ->groupBy('topics.name')
                              ->orderBy('count', 'desc')
                              ->get();

        $this->newLine();
        $this->info('📈 Final Summary:');
        $this->info("   Total Questions: {$totalQuestions}");
        $this->newLine();
        
        $this->info('   Questions per Topic:');
        foreach ($topicCounts as $topic) {
            $this->line("   • {$topic->name}: {$topic->count}");
        }
    }
}