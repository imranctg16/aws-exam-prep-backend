<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Topic;
use App\Models\Question;
use MongoDB\BSON\ObjectId;

class ImportQuestionsCommand extends Command
{
    protected $signature = 'questions:import {file?}';
    protected $description = 'Import topics and questions from JSON file';

    public function handle()
    {
        $filePath = $this->argument('file') ?: base_path('../aws_saa_questions_corrected.json');
        
        if (!file_exists($filePath)) {
            $this->error("JSON file not found at: {$filePath}");
            return 1;
        }

        $this->info("Reading JSON file: {$filePath}");
        
        $jsonContent = file_get_contents($filePath);
        $data = json_decode($jsonContent, true);
        
        if (!$data || !isset($data['topics'])) {
            $this->error('Invalid JSON format or missing topics data');
            return 1;
        }

        $this->info("Found exam: {$data['exam_info']['exam_code']} with {$data['exam_info']['total_questions']} questions");
        
        // Clear existing data
        $this->info('Clearing existing topics and questions...');
        Question::truncate();
        Topic::truncate();
        
        // Import topics and questions
        $this->importTopicsAndQuestions($data['topics']);
        
        $this->info('Import completed successfully!');
        return 0;
    }

    private function importTopicsAndQuestions($topicsData)
    {
        $topicOrder = 1;
        $totalQuestions = 0;
        
        foreach ($topicsData as $topicName => $questions) {
            $this->info("Processing topic: {$topicName} ({" . count($questions) . "} questions)");
            
            // Create topic
            $topic = Topic::create([
                'name' => $topicName,
                'slug' => $this->generateSlug($topicName),
                'description' => $this->generateDescription($topicName),
                'icon' => $this->generateIcon($topicName),
                'order' => $topicOrder++,
                'is_active' => true
            ]);
            
            // Import questions for this topic
            $questionCount = 0;
            foreach ($questions as $questionData) {
                try {
                    Question::create([
                        'topic_id' => $topic->_id,
                        'question_text' => isset($questionData['question_text']) ? $questionData['question_text'] : '',
                        'options' => $this->formatOptions(isset($questionData['options']) ? $questionData['options'] : []),
                        'correct_answer' => $this->getCorrectAnswerIndex(isset($questionData['correct_answer']) ? $questionData['correct_answer'] : 'A', isset($questionData['options']) ? $questionData['options'] : []),
                        'explanation' => isset($questionData['explanation']) ? $questionData['explanation'] : '',
                        'difficulty' => $this->determineDifficulty(isset($questionData['question_text']) ? $questionData['question_text'] : ''),
                        'tags' => $this->generateTags($topicName),
                        'is_active' => true
                    ]);
                    
                    $questionCount++;
                    $totalQuestions++;
                    
                } catch (\Exception $e) {
                    $questionNumber = isset($questionData['question_number']) ? $questionData['question_number'] : 'unknown';
                    $this->error("Error importing question {$questionNumber}: " . $e->getMessage());
                }
            }
            
            $this->info("  ✓ Imported {$questionCount} questions for {$topicName}");
        }
        
        $this->info("Total questions imported: {$totalQuestions}");
    }

    private function generateSlug($topicName)
    {
        return strtolower(str_replace([' ', '(', ')', ',', '&'], ['-', '', '', '', 'and'], $topicName));
    }

    private function generateDescription($topicName)
    {
        $descriptions = [
            'IAM & AWS CLI' => 'Identity and Access Management fundamentals and AWS CLI basics',
            'EC2 Fundamentals' => 'Elastic Compute Cloud basics and core concepts',
            'EC2 - Solutions Architect Associate Level' => 'Advanced EC2 concepts for Solutions Architect level',
            'EC2 Instance Storage' => 'EBS, EFS, Instance Store and storage options',
            'High Availability and Scalability (ELB & ASG)' => 'Elastic Load Balancing and Auto Scaling Groups',
            'AWS Fundamentals (RDS, Aurora, ElastiCache)' => 'Relational Database Service, Aurora, and ElastiCache',
            'Route 53' => 'DNS service and routing policies',
            'Amazon S3 Introduction' => 'Simple Storage Service basics and core features',
            'AWS SDK, IAM Roles & Policies' => 'AWS SDK usage and advanced IAM concepts',
            'Advanced Amazon S3' => 'Advanced S3 features, lifecycle, and optimization',
            'CloudFront & AWS Global Accelerator' => 'Content Delivery Network and Global Accelerator',
            'AWS Storage Extras' => 'Additional storage services and features',
            'Decoupling Applications (SQS, SNS, Kinesis, Active MQ)' => 'Message queues, notifications, and streaming services',
            'Containers on AWS (ECS, Fargate, ECR, EKS)' => 'Container services and orchestration on AWS',
            'Serverless Overviews from a Solutions Architect Perspective' => 'Serverless architecture and design patterns',
            'Serverless Solution Architecture Discussions' => 'Advanced serverless architecture discussions',
            'Databases in AWS' => 'Comprehensive overview of AWS database services',
            'Data & Analytics' => 'Data processing and analytics services',
            'Machine Learning (only high-level, skip deep dive)' => 'AWS Machine Learning services overview',
            'AWS Monitoring & Audit (CloudWatch, CloudTrail, Config)' => 'Monitoring, logging, and compliance services',
            'AWS Security & Encryption (KMS, Parameter Store, Shield, WAF)' => 'Security services and encryption in AWS',
            'Networking - VPC' => 'Virtual Private Cloud and advanced networking',
            'Disaster Recovery & Migrations' => 'Business continuity and migration strategies',
            'Other AWS Services' => 'Additional AWS services and features'
        ];

        return isset($descriptions[$topicName]) ? $descriptions[$topicName] : "AWS {$topicName} concepts and best practices";
    }

    private function generateIcon($topicName)
    {
        $icons = [
            'IAM & AWS CLI' => 'IAM',
            'EC2 Fundamentals' => 'EC2',
            'EC2 - Solutions Architect Associate Level' => 'EC2',
            'EC2 Instance Storage' => 'EBS',
            'High Availability and Scalability (ELB & ASG)' => 'ELB',
            'AWS Fundamentals (RDS, Aurora, ElastiCache)' => 'RDS',
            'Route 53' => 'R53',
            'Amazon S3 Introduction' => 'S3',
            'AWS SDK, IAM Roles & Policies' => 'SDK',
            'Advanced Amazon S3' => 'S3',
            'CloudFront & AWS Global Accelerator' => 'CF',
            'AWS Storage Extras' => 'STG',
            'Decoupling Applications (SQS, SNS, Kinesis, Active MQ)' => 'SQS',
            'Containers on AWS (ECS, Fargate, ECR, EKS)' => 'ECS',
            'Serverless Overviews from a Solutions Architect Perspective' => 'λ',
            'Serverless Solution Architecture Discussions' => 'λ',
            'Databases in AWS' => 'DB',
            'Data & Analytics' => 'DA',
            'Machine Learning (only high-level, skip deep dive)' => 'ML',
            'AWS Monitoring & Audit (CloudWatch, CloudTrail, Config)' => 'CW',
            'AWS Security & Encryption (KMS, Parameter Store, Shield, WAF)' => 'SEC',
            'Networking - VPC' => 'VPC',
            'Disaster Recovery & Migrations' => 'DR',
            'Other AWS Services' => 'AWS'
        ];

        return isset($icons[$topicName]) ? $icons[$topicName] : 'AWS';
    }

    private function formatOptions($options)
    {
        if (is_array($options)) {
            // Ensure options are in A, B, C, D order
            $formatted = [];
            foreach (['A', 'B', 'C', 'D'] as $key) {
                if (isset($options[$key])) {
                    $formatted[] = $options[$key];
                }
            }
            return $formatted;
        }
        return [];
    }

    private function getCorrectAnswerIndex($correctAnswer, $options)
    {
        if (is_array($options)) {
            $keys = ['A', 'B', 'C', 'D'];
            $index = array_search($correctAnswer, $keys);
            return $index !== false ? $index : 0;
        }
        return 0;
    }

    private function determineDifficulty($questionText)
    {
        $text = strtolower($questionText);
        
        if (strpos($text, 'advanced') !== false || 
            strpos($text, 'complex') !== false || 
            strpos($text, 'enterprise') !== false ||
            strpos($text, 'multiple') !== false) {
            return 'Hard';
        }
        
        if (strpos($text, 'basic') !== false || 
            strpos($text, 'simple') !== false || 
            strpos($text, 'getting started') !== false) {
            return 'Easy';
        }
        
        return 'Medium';
    }

    private function generateTags($topicName)
    {
        $tagMappings = [
            'IAM & AWS CLI' => ['iam', 'cli', 'security', 'access'],
            'EC2 Fundamentals' => ['ec2', 'compute', 'instances'],
            'EC2 - Solutions Architect Associate Level' => ['ec2', 'compute', 'advanced'],
            'EC2 Instance Storage' => ['ec2', 'storage', 'ebs', 'efs'],
            'High Availability and Scalability (ELB & ASG)' => ['elb', 'asg', 'scalability', 'availability'],
            'AWS Fundamentals (RDS, Aurora, ElastiCache)' => ['rds', 'aurora', 'elasticache', 'database'],
            'Route 53' => ['route53', 'dns', 'networking'],
            'Amazon S3 Introduction' => ['s3', 'storage', 'objects'],
            'AWS SDK, IAM Roles & Policies' => ['sdk', 'iam', 'roles', 'policies'],
            'Advanced Amazon S3' => ['s3', 'storage', 'advanced'],
            'CloudFront & AWS Global Accelerator' => ['cloudfront', 'cdn', 'global-accelerator'],
            'AWS Storage Extras' => ['storage', 'extras'],
            'Decoupling Applications (SQS, SNS, Kinesis, Active MQ)' => ['sqs', 'sns', 'kinesis', 'messaging'],
            'Containers on AWS (ECS, Fargate, ECR, EKS)' => ['ecs', 'fargate', 'ecr', 'eks', 'containers'],
            'Serverless Overviews from a Solutions Architect Perspective' => ['serverless', 'lambda', 'overview'],
            'Serverless Solution Architecture Discussions' => ['serverless', 'architecture', 'lambda'],
            'Databases in AWS' => ['databases', 'dynamodb', 'rds'],
            'Data & Analytics' => ['analytics', 'data', 'athena', 'glue'],
            'Machine Learning (only high-level, skip deep dive)' => ['ml', 'machine-learning', 'ai'],
            'AWS Monitoring & Audit (CloudWatch, CloudTrail, Config)' => ['monitoring', 'cloudwatch', 'cloudtrail', 'config'],
            'AWS Security & Encryption (KMS, Parameter Store, Shield, WAF)' => ['security', 'kms', 'waf', 'encryption'],
            'Networking - VPC' => ['vpc', 'networking', 'subnets'],
            'Disaster Recovery & Migrations' => ['disaster-recovery', 'migrations', 'backup'],
            'Other AWS Services' => ['aws', 'services', 'misc']
        ];

        return isset($tagMappings[$topicName]) ? $tagMappings[$topicName] : ['aws'];
    }
}