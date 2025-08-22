<?php

namespace App\Services;

use App\Models\Topic;
use Illuminate\Support\Facades\Log;

class QuestionTopicClassifier
{
    private $classificationRules;
    private $topics;

    public function __construct()
    {
        $this->loadClassificationRules();
        $this->loadTopics();
    }

    private function loadClassificationRules()
    {
        $rulesPath = base_path('topic-classification-rules.json');
        
        if (!file_exists($rulesPath)) {
            throw new \Exception('Topic classification rules file not found');
        }

        $this->classificationRules = json_decode(file_get_contents($rulesPath), true);
    }

    private function loadTopics()
    {
        $this->topics = Topic::pluck('_id', 'slug')->toArray();
    }

    /**
     * Classify a question and return the appropriate topic slug
     */
    public function classifyQuestion($questionText, $options = [], $explanation = '')
    {
        $fullText = $questionText . ' ' . implode(' ', $options) . ' ' . $explanation;
        $fullText = strtolower($fullText);
        
        $scores = [];
        $rules = $this->classificationRules['topic_classification_rules'];
        
        foreach ($rules as $topicSlug => $rule) {
            $score = $this->calculateTopicScore($fullText, $rule);
            if ($score > 0) {
                $scores[$topicSlug] = $score;
            }
        }

        // Sort by score (descending) and then by priority
        arsort($scores);
        
        $minScore = $this->classificationRules['classification_instructions']['minimum_score'];
        
        // If we have scores above minimum, return the highest
        if (!empty($scores) && max($scores) >= $minScore) {
            return array_key_first($scores);
        }
        
        // Handle ties by priority
        $maxScore = max($scores);
        $topScorers = array_keys(array_filter($scores, function($score) use ($maxScore) {
            return $score === $maxScore;
        }));
        
        if (count($topScorers) > 1) {
            return $this->resolveTieByPriority($topScorers);
        }
        
        // Fallback to default topic
        return $this->classificationRules['default_topic'];
    }

    private function calculateTopicScore($text, $rule)
    {
        $score = 0;
        
        // Check keywords (1 point each)
        foreach ($rule['keywords'] as $keyword) {
            if (strpos($text, strtolower($keyword)) !== false) {
                $score += 1;
            }
        }
        
        // Check services (2 points each)
        foreach ($rule['services'] as $service) {
            if (strpos($text, strtolower($service)) !== false) {
                $score += 2;
            }
        }
        
        // Check patterns (3 points each)
        foreach ($rule['patterns'] as $pattern) {
            if (strpos($text, strtolower($pattern)) !== false) {
                $score += 3;
            }
        }
        
        return $score;
    }

    private function resolveTieByPriority($topicSlugs)
    {
        $priority = $this->classificationRules['classification_priority'];
        
        foreach ($priority as $priorityTopic) {
            if (in_array($priorityTopic, $topicSlugs)) {
                return $priorityTopic;
            }
        }
        
        // If none found in priority list, return first
        return $topicSlugs[0];
    }

    /**
     * Get topic ID from slug
     */
    public function getTopicId($topicSlug)
    {
        return $this->topics[$topicSlug] ?? null;
    }

    /**
     * Classify and return topic ID directly
     */
    public function classifyQuestionToTopicId($questionText, $options = [], $explanation = '')
    {
        $topicSlug = $this->classifyQuestion($questionText, $options, $explanation);
        return $this->getTopicId($topicSlug);
    }

    /**
     * Test classification on sample questions
     */
    public function testClassification($questions)
    {
        $results = [];
        
        foreach ($questions as $question) {
            $topicSlug = $this->classifyQuestion(
                $question['question_text'],
                $question['options'] ?? [],
                $question['explanation'] ?? ''
            );
            
            $results[] = [
                'question' => substr($question['question_text'], 0, 100) . '...',
                'classified_topic' => $topicSlug,
                'topic_id' => $this->getTopicId($topicSlug)
            ];
        }
        
        return $results;
    }

    /**
     * Batch classify questions from PDF format
     */
    public function batchClassifyFromArray($questions)
    {
        $classified = [];
        
        foreach ($questions as $index => $question) {
            try {
                $topicSlug = $this->classifyQuestion(
                    $question['question_text'] ?? '',
                    $question['options'] ?? [],
                    $question['explanation'] ?? ''
                );
                
                $classified[] = array_merge($question, [
                    'topic_slug' => $topicSlug,
                    'topic_id' => $this->getTopicId($topicSlug),
                    'classification_confidence' => $this->getClassificationConfidence($question, $topicSlug)
                ]);
                
            } catch (\Exception $e) {
                Log::error("Error classifying question {$index}: " . $e->getMessage());
                
                $classified[] = array_merge($question, [
                    'topic_slug' => $this->classificationRules['default_topic'],
                    'topic_id' => $this->getTopicId($this->classificationRules['default_topic']),
                    'classification_confidence' => 'low',
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return $classified;
    }

    private function getClassificationConfidence($question, $topicSlug)
    {
        $fullText = ($question['question_text'] ?? '') . ' ' . 
                   implode(' ', $question['options'] ?? []) . ' ' . 
                   ($question['explanation'] ?? '');
        
        $rule = $this->classificationRules['topic_classification_rules'][$topicSlug];
        $score = $this->calculateTopicScore(strtolower($fullText), $rule);
        
        if ($score >= 10) return 'high';
        if ($score >= 5) return 'medium';
        return 'low';
    }
}