resource "aws_cloudwatch_log_group" "app" {
  name              = "/shortio/dev/application"
  retention_in_days = 7

  tags = {
    Name        = "shortio-dev-logs"
    Environment = var.environment
  }
}