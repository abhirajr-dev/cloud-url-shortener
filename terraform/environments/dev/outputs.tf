output "vpc_id" {
  value = aws_vpc.main.id
}

output "alb_dns_name" {
  description = "Application Load Balancer URL"
  value       = aws_lb.app.dns_name
}

output "rds_endpoint" {
  description = "RDS database endpoint"
  value       = aws_db_instance.main.endpoint
}

output "s3_backup_bucket" {
  description = "S3 backup bucket name"
  value       = aws_s3_bucket.backups.bucket
}