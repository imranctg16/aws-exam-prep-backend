<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Support\Facades\DB;

class ImportOrganizedQuestions extends Command
{
    protected $signature = 'aws:import-organized-questions 
                           {json_path? : Path to the organized AWS SAA questions JSON file} 
                           {--clear : Clear existing questions and topics before import}';

    protected $description = 'Import AWS SAA questions from organized JSON file with proper topic mapping and explanations';

    private $topicMapping = [];

    public function handle()
    {
        $this->info('🚀 Starting Organized AWS SAA Questions Import');
        $this->info('=============================================');

        // Get JSON path
        $jsonPath = $this->argument('json_path') ?: base_path('aws_saa_questions_reorganized.json');
        
        if (!file_exists($jsonPath)) {
            $this->error("❌ JSON file not found: {$jsonPath}");
            return 1;
        }

        try {
            // Load and parse JSON
            $this->info('📄 Loading organized questions from JSON...');
            $jsonContent = file_get_contents($jsonPath);
            $data = json_decode($jsonContent, true);
            
            if (!$data) {
                throw new \Exception("Invalid JSON format");
            }

            $this->info("✅ Found " . $data['exam_info']['total_questions'] . " total questions");
            $this->info("📅 Data from: " . $data['exam_info']['update_date']);

            // Clear existing data if requested
            if ($this->option('clear')) {
                $this->clearExistingData();
            }

            // Create/update topics
            $this->info('📋 Creating topics...');
            $this->createTopics($data['topics']);

            // Import questions
            $this->info('💾 Importing questions...');
            $this->importQuestions($data['topics']);

            // Show summary
            $this->showSummary();

            $this->info('🎉 Import completed successfully!');
            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Error during import: " . $e->getMessage());
            return 1;
        }
    }

    private function clearExistingData()
    {
        $questionCount = Question::count();
        $topicCount = Topic::count();
        
        Question::truncate();
        Topic::truncate();
        
        $this->info("🗑️  Cleared {$questionCount} questions and {$topicCount} topics");
    }

    private function createTopics($topicsData)
    {
        $order = 3; // Start from 3 as per your original numbering
        
        foreach ($topicsData as $topicName => $questions) {
            // Create slug from topic name
            $slug = $this->generateSlug($topicName);
            
            // Create topic
            $topic = Topic::create([
                'name' => $topicName,
                'slug' => $slug,
                'description' => $this->generateDescription($topicName),
                'icon' => $this->generateIcon($topicName),
                'order' => $order,
                'is_active' => true
            ]);

            $this->topicMapping[$topicName] = $topic->_id;
            
            $this->line("   • {$topicName} (slug: {$slug})");
            $order++;
        }
        
        $this->info("✅ Created " . count($topicsData) . " topics");
    }

    private function generateSlug($topicName)
    {
        // Convert topic name to slug
        $slug = strtolower($topicName);
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/\s+/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug); // Replace multiple dashes with single dash
        $slug = trim($slug, '-');
        
        // Handle specific cases for consistency
        $mappings = [
            'iam-aws-cli' => 'iam-aws-cli',
            'ec2-solutions-architect-associate-level' => 'ec2-solutions-architect',
            'networking-vpc' => 'networking-vpc',
            'high-availability-and-scalability-elb-asg' => 'high-availability-scalability',
            'aws-fundamentals-rds-aurora-elasticache' => 'aws-fundamentals-rds',
            'route-53' => 'route53',
            'amazon-s3-introduction' => 's3-introduction',
            'cloudfront-aws-global-accelerator' => 'cloudfront-global-accelerator',
            'aws-storage-extras' => 'aws-storage-extras',
            'decoupling-applications-sqs-sns-kinesis-active-mq' => 'decoupling-applications',
            'containers-on-aws-ecs-fargate-ecr-eks' => 'containers-aws',
            'serverless-overviews-from-a-solutions-architect-perspective' => 'serverless-overview',
            'serverless-solution-architecture-discussions' => 'serverless-architecture',
            'databases-in-aws' => 'databases-aws',
            'data-analytics' => 'data-analytics',
            'aws-monitoring-audit-cloudwatch-cloudtrail-config' => 'monitoring-audit',
            'aws-security-encryption-kms-parameter-store-shield-waf' => 'security-encryption',
            'networking-vpc' => 'networking-vpc',
            'disaster-recovery-migrations' => 'disaster-recovery-migrations',
            'other-aws-services' => 'other-aws-services'
        ];
        
        return isset($mappings[$slug]) ? $mappings[$slug] : $slug;
    }

    private function generateDescription($topicName)
    {
        $descriptions = [
            'IAM & AWS CLI' => 'Identity and Access Management fundamentals and AWS CLI basics',
            'EC2 - Solutions Architect Associate Level' => 'Advanced EC2 concepts for Solutions Architect level',
            'High Availability and Scalability (ELB & ASG)' => 'Elastic Load Balancing and Auto Scaling Groups',
            'AWS Fundamentals (RDS, Aurora, ElastiCache)' => 'Relational Database Service, Aurora, and ElastiCache',
            'Route 53' => 'DNS service and routing policies',
            'Amazon S3 Introduction' => 'Simple Storage Service basics and core features',
            'CloudFront & AWS Global Accelerator' => 'Content Delivery Network and Global Accelerator',
            'AWS Storage Extras' => 'Additional storage services and features',
            'Decoupling Applications (SQS, SNS, Kinesis, Active MQ)' => 'Message queues, notifications, and streaming services',
            'Containers on AWS (ECS, Fargate, ECR, EKS)' => 'Container services and orchestration on AWS',
            'Serverless Overviews from a Solutions Architect Perspective' => 'Serverless architecture and design patterns',
            'Serverless Solution Architecture Discussions' => 'Advanced serverless architecture discussions',
            'Databases in AWS' => 'Comprehensive overview of AWS database services',
            'Data & Analytics' => 'Data processing and analytics services',
            'AWS Monitoring & Audit (CloudWatch, CloudTrail, Config)' => 'Monitoring, logging, and compliance services',
            'AWS Security & Encryption (KMS, Parameter Store, Shield, WAF)' => 'Security services and encryption in AWS',
            'Networking - VPC' => 'Virtual Private Cloud and advanced networking',
            'Disaster Recovery & Migrations' => 'Business continuity and migration strategies',
            'Other AWS Services' => 'Miscellaneous AWS services and features'
        ];
        
        return isset($descriptions[$topicName]) ? $descriptions[$topicName] : 'AWS service and concepts';
    }

    private function generateIcon($topicName)
    {
        $icons = [
            'IAM & AWS CLI' => 'IAM',
            'EC2 - Solutions Architect Associate Level' => 'EC2',
            'High Availability and Scalability (ELB & ASG)' => 'ELB',
            'AWS Fundamentals (RDS, Aurora, ElastiCache)' => 'RDS',
            'Route 53' => 'R53',
            'Amazon S3 Introduction' => 'S3',
            'CloudFront & AWS Global Accelerator' => 'CF',
            'AWS Storage Extras' => 'STG',
            'Decoupling Applications (SQS, SNS, Kinesis, Active MQ)' => 'SQS',
            'Containers on AWS (ECS, Fargate, ECR, EKS)' => 'ECS',
            'Serverless Overviews from a Solutions Architect Perspective' => 'λ',
            'Serverless Solution Architecture Discussions' => 'λ',
            'Databases in AWS' => 'DB',
            'Data & Analytics' => 'DA',
            'AWS Monitoring & Audit (CloudWatch, CloudTrail, Config)' => 'CW',
            'AWS Security & Encryption (KMS, Parameter Store, Shield, WAF)' => 'SEC',
            'Networking - VPC' => 'VPC',
            'Disaster Recovery & Migrations' => 'DR',
            'Other AWS Services' => 'AWS'
        ];
        
        return isset($icons[$topicName]) ? $icons[$topicName] : 'AWS';
    }

    private function importQuestions($topicsData)
    {
        $totalQuestions = 0;
        $imported = 0;
        $errors = 0;

        // Count total questions first
        foreach ($topicsData as $questions) {
            $totalQuestions += count($questions);
        }

        $progressBar = $this->output->createProgressBar($totalQuestions);
        $progressBar->setFormat('Importing: %current%/%max% [%bar%] %percent:3s%%');

        foreach ($topicsData as $topicName => $questions) {
            $topicId = $this->topicMapping[$topicName];
            
            foreach ($questions as $questionData) {
                try {
                    // Convert options object to array
                    $options = [];
                    if (isset($questionData['options']) && is_array($questionData['options'])) {
                        // Sort options by key (A, B, C, D)
                        ksort($questionData['options']);
                        $options = array_values($questionData['options']);
                    }

                    // Convert correct answer letter to index
                    $correctAnswerIndex = 0;
                    if (isset($questionData['correct_answer'])) {
                        $letter = strtoupper($questionData['correct_answer']);
                        $correctAnswerIndex = ord($letter) - ord('A');
                    }

                    // Ensure correct answer index is valid
                    if ($correctAnswerIndex < 0 || $correctAnswerIndex >= count($options)) {
                        $correctAnswerIndex = 0;
                    }

                    // Estimate difficulty
                    $difficulty = $this->estimateDifficulty(
                        isset($questionData['question_text']) ? $questionData['question_text'] : '',
                        $options
                    );

                    // Generate tags
                    $tags = $this->generateTags($questionData, $topicName);

                    Question::create([
                        'topic_id' => $topicId,
                        'question_text' => isset($questionData['question_text']) ? $questionData['question_text'] : '',
                        'options' => $options,
                        'correct_answer' => $correctAnswerIndex,
                        'explanation' => isset($questionData['explanation']) ? $questionData['explanation'] : 'No explanation provided.',
                        'difficulty' => $difficulty,
                        'tags' => $tags,
                        'is_active' => true
                    ]);

                    $imported++;
                    $progressBar->advance();

                } catch (\Exception $e) {
                    $errors++;
                    $questionNumber = isset($questionData['question_number']) ? $questionData['question_number'] : 'unknown';
                    $this->error("Failed to import question {$questionNumber}: " . $e->getMessage());
                }
            }
        }

        $progressBar->finish();
        $this->newLine();
        
        $this->info("✅ Successfully imported {$imported} questions");
        if ($errors > 0) {
            $this->warn("⚠️  {$errors} questions failed to import");
        }
    }

    private function estimateDifficulty($questionText, $options)
    {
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

    private function generateTags($questionData, $topicName)
    {
        $tags = [strtolower(str_replace(' ', '-', $topicName))];
        
        $fullText = strtolower(
            (isset($questionData['question_text']) ? $questionData['question_text'] : '') . ' ' . 
            implode(' ', isset($questionData['options']) ? $questionData['options'] : []) . ' ' .
            (isset($questionData['explanation']) ? $questionData['explanation'] : '')
        );
        
        $serviceTags = [
            'ec2' => 'ec2', 's3' => 's3', 'rds' => 'rds', 'lambda' => 'lambda',
            'vpc' => 'vpc', 'iam' => 'iam', 'cloudfront' => 'cloudfront',
            'route 53' => 'route53', 'elb' => 'elb', 'auto scaling' => 'autoscaling',
            'sqs' => 'sqs', 'sns' => 'sns', 'kinesis' => 'kinesis',
            'dynamodb' => 'dynamodb', 'elasticache' => 'elasticache'
        ];
        
        foreach ($serviceTags as $keyword => $tag) {
            if (strpos($fullText, $keyword) !== false) {
                $tags[] = $tag;
            }
        }
        
        return array_unique($tags);
    }

    private function showSummary()
    {
        $totalQuestions = Question::count();
        $totalTopics = Topic::count();

        $this->newLine();
        $this->info('📈 Final Summary:');
        $this->info("   Total Topics: {$totalTopics}");
        $this->info("   Total Questions: {$totalQuestions}");
        $this->newLine();
        
        $this->info('   Questions per Topic:');
        foreach ($this->topicMapping as $topicName => $topicId) {
            $count = Question::where('topic_id', $topicId)->count();
            $this->line("   • {$topicName}: {$count}");
        }
    }
}