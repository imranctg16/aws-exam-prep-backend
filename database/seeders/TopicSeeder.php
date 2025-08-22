<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Topic;

class TopicSeeder extends Seeder
{
    public function run()
    {
        $topics = [
            [
                'name' => 'IAM & AWS CLI',
                'slug' => 'iam-aws-cli',
                'description' => 'Identity and Access Management fundamentals and AWS CLI basics',
                'icon' => 'IAM',
                'order' => 3,
                'is_active' => true
            ],
            [
                'name' => 'EC2 Fundamentals',
                'slug' => 'ec2-fundamentals',
                'description' => 'Elastic Compute Cloud basics and core concepts',
                'icon' => 'EC2',
                'order' => 4,
                'is_active' => true
            ],
            [
                'name' => 'EC2 - Solutions Architect Associate Level',
                'slug' => 'ec2-solutions-architect',
                'description' => 'Advanced EC2 concepts for Solutions Architect level',
                'icon' => 'EC2',
                'order' => 5,
                'is_active' => true
            ],
            [
                'name' => 'EC2 Instance Storage',
                'slug' => 'ec2-instance-storage',
                'description' => 'EBS, EFS, Instance Store and storage options',
                'icon' => 'EBS',
                'order' => 6,
                'is_active' => true
            ],
            [
                'name' => 'High Availability and Scalability (ELB & ASG)',
                'slug' => 'high-availability-scalability',
                'description' => 'Elastic Load Balancing and Auto Scaling Groups',
                'icon' => 'ELB',
                'order' => 7,
                'is_active' => true
            ],
            [
                'name' => 'AWS Fundamentals (RDS, Aurora, ElastiCache)',
                'slug' => 'aws-fundamentals-rds',
                'description' => 'Relational Database Service, Aurora, and ElastiCache',
                'icon' => 'RDS',
                'order' => 8,
                'is_active' => true
            ],
            [
                'name' => 'Route 53',
                'slug' => 'route53',
                'description' => 'DNS service and routing policies',
                'icon' => 'R53',
                'order' => 9,
                'is_active' => true
            ],
            [
                'name' => 'Amazon S3 Introduction',
                'slug' => 's3-introduction',
                'description' => 'Simple Storage Service basics and core features',
                'icon' => 'S3',
                'order' => 10,
                'is_active' => true
            ],
            [
                'name' => 'AWS SDK, IAM Roles & Policies',
                'slug' => 'aws-sdk-iam-roles',
                'description' => 'AWS SDK usage and advanced IAM concepts',
                'icon' => 'SDK',
                'order' => 11,
                'is_active' => true
            ],
            [
                'name' => 'Advanced Amazon S3',
                'slug' => 'advanced-s3',
                'description' => 'Advanced S3 features, lifecycle, and optimization',
                'icon' => 'S3',
                'order' => 12,
                'is_active' => true
            ],
            [
                'name' => 'CloudFront & AWS Global Accelerator',
                'slug' => 'cloudfront-global-accelerator',
                'description' => 'Content Delivery Network and Global Accelerator',
                'icon' => 'CF',
                'order' => 13,
                'is_active' => true
            ],
            [
                'name' => 'AWS Storage Extras',
                'slug' => 'aws-storage-extras',
                'description' => 'Additional storage services and features',
                'icon' => 'STG',
                'order' => 14,
                'is_active' => true
            ],
            [
                'name' => 'Decoupling Applications (SQS, SNS, Kinesis, Active MQ)',
                'slug' => 'decoupling-applications',
                'description' => 'Message queues, notifications, and streaming services',
                'icon' => 'SQS',
                'order' => 15,
                'is_active' => true
            ],
            [
                'name' => 'Containers on AWS (ECS, Fargate, ECR, EKS)',
                'slug' => 'containers-aws',
                'description' => 'Container services and orchestration on AWS',
                'icon' => 'ECS',
                'order' => 16,
                'is_active' => true
            ],
            [
                'name' => 'Serverless Overviews from a Solutions Architect Perspective',
                'slug' => 'serverless-overview',
                'description' => 'Serverless architecture and design patterns',
                'icon' => 'λ',
                'order' => 17,
                'is_active' => true
            ],
            [
                'name' => 'Serverless Solution Architecture Discussions',
                'slug' => 'serverless-architecture',
                'description' => 'Advanced serverless architecture discussions',
                'icon' => 'λ',
                'order' => 18,
                'is_active' => true
            ],
            [
                'name' => 'Databases in AWS',
                'slug' => 'databases-aws',
                'description' => 'Comprehensive overview of AWS database services',
                'icon' => 'DB',
                'order' => 19,
                'is_active' => true
            ],
            [
                'name' => 'Data & Analytics',
                'slug' => 'data-analytics',
                'description' => 'Data processing and analytics services',
                'icon' => 'DA',
                'order' => 20,
                'is_active' => true
            ],
            [
                'name' => 'Machine Learning (only high-level, skip deep dive)',
                'slug' => 'machine-learning',
                'description' => 'AWS Machine Learning services overview',
                'icon' => 'ML',
                'order' => 21,
                'is_active' => true
            ],
            [
                'name' => 'AWS Monitoring & Audit (CloudWatch, CloudTrail, Config)',
                'slug' => 'monitoring-audit',
                'description' => 'Monitoring, logging, and compliance services',
                'icon' => 'CW',
                'order' => 22,
                'is_active' => true
            ],
            [
                'name' => 'IAM Advanced',
                'slug' => 'iam-advanced',
                'description' => 'Advanced Identity and Access Management concepts',
                'icon' => 'IAM',
                'order' => 23,
                'is_active' => true
            ],
            [
                'name' => 'AWS Security & Encryption (KMS, Parameter Store, Shield, WAF)',
                'slug' => 'security-encryption',
                'description' => 'Security services and encryption in AWS',
                'icon' => 'SEC',
                'order' => 24,
                'is_active' => true
            ],
            [
                'name' => 'Networking - VPC',
                'slug' => 'networking-vpc',
                'description' => 'Virtual Private Cloud and advanced networking',
                'icon' => 'VPC',
                'order' => 25,
                'is_active' => true
            ],
            [
                'name' => 'Disaster Recovery & Migrations',
                'slug' => 'disaster-recovery-migrations',
                'description' => 'Business continuity and migration strategies',
                'icon' => 'DR',
                'order' => 26,
                'is_active' => true
            ]
        ];

        foreach ($topics as $topic) {
            Topic::create($topic);
        }
    }
}