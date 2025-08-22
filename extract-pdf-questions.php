<?php

// Load classification rules
$classificationRules = json_decode(file_get_contents('topic-classification-rules.json'), true);

function classifyQuestion($questionText, $options, $explanation = '') {
    global $classificationRules;
    
    $fullText = strtolower($questionText . ' ' . implode(' ', $options) . ' ' . $explanation);
    $topicRules = $classificationRules['topic_classification_rules'];
    
    $scores = [];
    
    foreach ($topicRules as $topicSlug => $rule) {
        $score = 0;
        
        // Check keywords (1 point each)
        foreach ($rule['keywords'] as $keyword) {
            if (strpos($fullText, strtolower($keyword)) !== false) {
                $score += 1;
            }
        }
        
        // Check services (2 points each)
        foreach ($rule['services'] as $service) {
            if (strpos($fullText, strtolower($service)) !== false) {
                $score += 2;
            }
        }
        
        // Check patterns (3 points each)
        foreach ($rule['patterns'] as $pattern) {
            if (strpos($fullText, strtolower($pattern)) !== false) {
                $score += 3;
            }
        }
        
        if ($score > 0) {
            $scores[$topicSlug] = $score;
        }
    }
    
    if (empty($scores)) {
        return $classificationRules['default_topic'];
    }
    
    arsort($scores);
    return array_key_first($scores);
}

function extractQuestionsFromPDF($pdfPath) {
    echo "Extracting text from PDF...\n";
    
    // Extract all text from PDF
    $command = "pdftotext \"$pdfPath\" -";
    $fullText = shell_exec($command);
    
    if (!$fullText) {
        throw new Exception("Failed to extract text from PDF");
    }
    
    echo "Processing extracted text...\n";
    
    // Split into lines and process
    $lines = explode("\n", $fullText);
    $questions = [];
    $currentQuestion = null;
    $questionNumber = 0;
    
    $i = 0;
    while ($i < count($lines)) {
        $line = trim($lines[$i]);
        
        // Look for question pattern
        if (preg_match('/^Question #(\d+)$/', $line, $matches)) {
            // Save previous question if exists
            if ($currentQuestion && isQuestionComplete($currentQuestion)) {
                $questions[] = $currentQuestion;
            }
            
            $questionNumber = intval($matches[1]);
            $currentQuestion = [
                'question_number' => $questionNumber,
                'question_text' => '',
                'options' => [],
                'correct_answer' => -1,
                'explanation' => '',
                'difficulty' => 'Medium',
                'tags' => []
            ];
            
            echo "Processing Question #$questionNumber\n";
        }
        // Collect question text
        else if ($currentQuestion && empty($currentQuestion['question_text']) && 
                 !empty($line) && 
                 !preg_match('/^[A-D]\./', $line) && 
                 !preg_match('/^Correct Answer:/', $line) &&
                 !preg_match('/^Community vote/', $line) &&
                 !preg_match('/^Topic \d+/', $line)) {
            
            // Continue collecting question text until we hit options
            $questionText = $line;
            $j = $i + 1;
            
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
            $i = $j - 1; // Adjust index
        }
        // Collect options
        else if ($currentQuestion && preg_match('/^([A-D])\.(.+)$/', $line, $matches)) {
            $optionLetter = $matches[1];
            $optionText = trim($matches[2]);
            
            // Continue collecting option text if it spans multiple lines
            $j = $i + 1;
            while ($j < count($lines)) {
                $nextLine = trim($lines[$j]);
                
                if (preg_match('/^[A-D]\./', $nextLine) || 
                    preg_match('/^Correct Answer:/', $nextLine) ||
                    empty($nextLine)) {
                    break;
                }
                
                $optionText .= ' ' . $nextLine;
                $j++;
            }
            
            $currentQuestion['options'][] = trim($optionText);
            $i = $j - 1; // Adjust index
        }
        // Collect correct answer
        else if ($currentQuestion && preg_match('/^Correct Answer:\s*([A-D])/', $line, $matches)) {
            $correctLetter = $matches[1];
            $currentQuestion['correct_answer'] = ord($correctLetter) - ord('A'); // Convert A=0, B=1, C=2, D=3
        }
        
        $i++;
    }
    
    // Add the last question
    if ($currentQuestion && isQuestionComplete($currentQuestion)) {
        $questions[] = $currentQuestion;
    }
    
    return $questions;
}

function isQuestionComplete($question) {
    return !empty($question['question_text']) && 
           count($question['options']) >= 2 && 
           $question['correct_answer'] >= 0;
}

function generateExplanations($questions) {
    echo "Generating explanations based on correct answers...\n";
    
    foreach ($questions as &$question) {
        if (empty($question['explanation'])) {
            $correctOption = $question['options'][$question['correct_answer']] ?? '';
            $question['explanation'] = "The correct answer is: " . $correctOption;
        }
    }
    
    return $questions;
}

function classifyAndProcessQuestions($questions) {
    echo "Classifying questions by topic...\n";
    
    $topicCounts = [];
    
    foreach ($questions as &$question) {
        // Classify the question
        $topicSlug = classifyQuestion(
            $question['question_text'],
            $question['options'],
            $question['explanation']
        );
        
        $question['topic_slug'] = $topicSlug;
        
        // Generate tags based on classification
        $question['tags'] = generateTags($question['question_text'], $question['options'], $topicSlug);
        
        // Estimate difficulty based on question complexity
        $question['difficulty'] = estimateDifficulty($question['question_text'], $question['options']);
        
        // Count topics
        if (!isset($topicCounts[$topicSlug])) {
            $topicCounts[$topicSlug] = 0;
        }
        $topicCounts[$topicSlug]++;
    }
    
    echo "\nTopic Distribution:\n";
    arsort($topicCounts);
    foreach ($topicCounts as $topic => $count) {
        echo "- $topic: $count questions\n";
    }
    
    return $questions;
}

function generateTags($questionText, $options, $topicSlug) {
    $tags = [$topicSlug];
    $fullText = strtolower($questionText . ' ' . implode(' ', $options));
    
    // Add common service tags
    $serviceTags = [
        'ec2' => 'EC2', 's3' => 'S3', 'rds' => 'RDS', 'lambda' => 'Lambda',
        'vpc' => 'VPC', 'iam' => 'IAM', 'cloudfront' => 'CloudFront',
        'route 53' => 'Route53', 'elb' => 'ELB', 'autoscaling' => 'AutoScaling'
    ];
    
    foreach ($serviceTags as $keyword => $tag) {
        if (strpos($fullText, $keyword) !== false) {
            $tags[] = strtolower($tag);
        }
    }
    
    return array_unique($tags);
}

function estimateDifficulty($questionText, $options) {
    $text = strtolower($questionText . ' ' . implode(' ', $options));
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

// Main execution
try {
    $pdfPath = '/home/bs893/Workspace/Personal/Portfolio Projects/aws-exam-prep/AWS SAA-C03_CSL-v24.09.21.975.pdf';
    $outputPath = '/home/bs893/Workspace/Personal/Portfolio Projects/aws-exam-prep/aws-questions-processed.json';
    
    echo "Starting AWS SAA-C03 Question Extraction\n";
    echo "======================================\n\n";
    
    // Extract questions from PDF
    $questions = extractQuestionsFromPDF($pdfPath);
    echo "Extracted " . count($questions) . " questions from PDF\n\n";
    
    // Generate explanations
    $questions = generateExplanations($questions);
    
    // Classify and process questions
    $questions = classifyAndProcessQuestions($questions);
    
    // Save processed questions
    file_put_contents($outputPath, json_encode($questions, JSON_PRETTY_PRINT));
    echo "\nProcessed questions saved to: $outputPath\n";
    
    echo "\nExtraction completed successfully!\n";
    echo "Total questions: " . count($questions) . "\n";
    
    // Validate we have 975 questions
    if (count($questions) != 975) {
        echo "WARNING: Expected 975 questions, but extracted " . count($questions) . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}