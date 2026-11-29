resource "aws_ssm_parameter" "db_password" {
  name        = "/shortio/dev/db_password"
  description = "Short.io RDS MySQL password"
  type        = "SecureString"
  value       = var.db_password

  tags = {
    Name        = "shortio-db-password"
    Environment = var.environment
  }
}