
data "aws_ami" "amazon_linux" {
  most_recent = true
  owners      = ["amazon"]

  filter {
    name   = "name"
    values = ["al2023-ami-2023.*-x86_64"]
  }

  filter {
    name   = "architecture"
    values = ["x86_64"]
  }
}

resource "aws_launch_template" "app" {
  name_prefix   = "${var.project_name}-${var.environment}-"
  image_id      = data.aws_ami.amazon_linux.id
  instance_type = "t3.micro"

  iam_instance_profile {
    name = aws_iam_instance_profile.ec2.name
  }

  vpc_security_group_ids = [aws_security_group.ec2.id]

  depends_on = [
    aws_ssm_parameter.db_password,
    aws_db_instance.main,
    aws_iam_role_policy.ssm_db_password
  ]

  user_data = base64encode(<<-EOF
    #!/bin/bash
    set -e

    dnf update -y
    dnf install -y git nginx php php-fpm php-mysqlnd php-mbstring awscli-2 mariadb105

    mkdir -p /var/www

    git clone https://github.com/abhirajr-dev/cloud-url-shortener.git /var/www/shortio

    chown -R ec2-user:nginx /var/www/shortio
    chmod -R 755 /var/www/shortio

    DB_HOST="${aws_db_instance.main.address}"
    DB_USERNAME="${var.db_username}"
    DB_NAME="shortio"

    DB_PASSWORD=$(aws ssm get-parameter \
      --name "/shortio/dev/db_password" \
      --with-decryption \
      --query "Parameter.Value" \
      --output text \
      --region ap-south-1)

    if [ -z "$DB_PASSWORD" ]; then
      echo "ERROR: Could not retrieve database password"
      exit 1
    fi

    # Create a protected MariaDB client configuration
    cat > /root/.my.cnf <<MYSQL
    [client]
    host=$DB_HOST
    user=$DB_USERNAME
    password=$DB_PASSWORD
    MYSQL

    chmod 600 /root/.my.cnf

    # Wait for RDS to accept connections
    DB_READY=0

    for i in {1..60}; do
      if mariadb --defaults-extra-file=/root/.my.cnf \
        --execute="SELECT 1" "$DB_NAME" >/dev/null 2>&1; then
        DB_READY=1
        break
      fi

      sleep 10
    done

    if [ "$DB_READY" -ne 1 ]; then
      echo "ERROR: RDS connection timed out"
      exit 1
    fi

    # Initialize database tables
    mariadb --defaults-extra-file=/root/.my.cnf \
      "$DB_NAME" < /var/www/shortio/database/init.sql

    rm -f /root/.my.cnf

    # Prepare application database configuration
    cp /var/www/shortio/app/config/database.example.php \
       /var/www/shortio/app/config/database.php

    # Configure PHP-FPM database environment
    cat >> /etc/php-fpm.d/www.conf <<PHPFPM

    ; Short.io RDS configuration
    env[DB_HOST] = "$DB_HOST"
    env[DB_NAME] = "$DB_NAME"
    env[DB_USERNAME] = "$DB_USERNAME"
    env[DB_PASSWORD] = "$DB_PASSWORD"
    PHPFPM

    chmod 600 /etc/php-fpm.d/www.conf

    cat > /etc/nginx/nginx.conf <<'NGINX'
    user nginx;
    worker_processes auto;
    error_log /var/log/nginx/error.log;
    pid /run/nginx.pid;

    events {
        worker_connections 1024;
    }

    http {
        include /etc/nginx/mime.types;
        default_type application/octet-stream;
        sendfile on;
        keepalive_timeout 65;
        include /etc/nginx/conf.d/*.conf;
    }
    NGINX

    rm -f /etc/nginx/conf.d/default.conf

    cat > /etc/nginx/conf.d/shortio.conf <<'NGINX'
    server {
        listen 80 default_server;
        server_name _;

        root /var/www/shortio/app/public;
        index index.html;

        location / {
            try_files $uri $uri/ =404;
        }

        location = /r.php {
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME /var/www/shortio/app/r.php;
            fastcgi_pass unix:/run/php-fpm/www.sock;
        }

        location ~ ^/api/(.+\.php)$ {
            root /var/www/shortio/app;
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
            fastcgi_pass unix:/run/php-fpm/www.sock;
        }

        location ~ \.php$ {
            return 404;
        }
    }
    NGINX

    nginx -t

    systemctl enable php-fpm
    systemctl enable nginx

    systemctl restart php-fpm
    systemctl restart nginx
  EOF
  )

  tag_specifications {
    resource_type = "instance"

    tags = {
      Name = "${var.project_name}-${var.environment}-app"
    }
  }
}

resource "aws_autoscaling_group" "app" {
  name                = "${var.project_name}-${var.environment}-asg"
  min_size            = 1
  max_size            = 2
  desired_capacity    = 1
  vpc_zone_identifier = aws_subnet.public[*].id

  target_group_arns = [aws_lb_target_group.app.arn]

  launch_template {
    id      = aws_launch_template.app.id
    version = "$Latest"
  }

  health_check_type         = "ELB"
  health_check_grace_period = 180

  tag {
    key                 = "Name"
    value               = "${var.project_name}-${var.environment}-app"
    propagate_at_launch = true
  }
}
