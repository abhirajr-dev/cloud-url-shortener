variable "project_name" {
  description = "Project name"
  type        = string
  default     = "shortio"
}

variable "aws_region" {
  description = "AWS deployment region"
  type        = string
  default     = "ap-south-1"
}

variable "environment" {
  description = "Deployment environment"
  type        = string
  default     = "dev"
}

variable "vpc_cidr" {
  description = "VPC network CIDR"
  type        = string
  default     = "10.0.0.0/16"
}
variable "db_username" {
  description = "RDS master username"
  type        = string
  default     = "shortio_admin"
}

variable "db_password" {
  description = "RDS master password"
  type        = string
  sensitive   = true
}