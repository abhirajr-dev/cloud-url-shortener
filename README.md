# short.io — URL Shortener and Analytics Platform

A PHP-based URL shortener and analytics platform built with Docker, MySQL, and modern DevOps practices. The project includes automated integration testing and container monitoring with Prometheus, Grafana, and cAdvisor.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Project Objectives](#2-project-objectives)
3. [Key Features](#3-key-features)
4. [Architecture Overview](#4-architecture-overview)
5. [Technology Stack](#5-technology-stack)
6. [Project Directory Structure](#6-project-directory-structure)
7. [Secrets and Security Policy](#7-secrets-and-security-policy)
8. [Integration Testing](#8-integration-testing)
9. [Monitoring and Observability](#9-monitoring-and-observability)
10. [Current Implementation Status](#10-current-implementation-status)

---

## 1. Project Overview

**short.io** is a URL shortening and analytics platform developed using PHP, MySQL, and modern DevOps practices.

The application allows users to create short URLs, manage links, redirect visitors, and track link-click activity through an analytics interface.

The project demonstrates practical DevOps implementation through containerization, automated testing, infrastructure configuration, and monitoring.

### Core Implementation

- PHP-based backend for URL shortening and redirect handling.
- MySQL database for storing URLs and click analytics.
- Nginx as the web server.
- Docker and Docker Compose for containerization and local orchestration.
- Isolated integration testing environment.
- GitHub Actions for automated testing.
- Terraform for infrastructure-as-code practice.
- Ansible for configuration-management practice.
- Prometheus for metrics collection.
- Grafana for dashboards and alert notifications.
- cAdvisor for Docker container resource monitoring.

The current implementation runs locally using Docker Compose. AWS deployment is not active, and Kubernetes is not used.

---

## 2. Project Objectives

- **URL Management:** Create and manage short links from longer URLs.
- **Link Analytics:** Record click events and provide analytics for shortened links.
- **Reliable Data Storage:** Store URL information and click events in MySQL.
- **Containerization:** Run application components in isolated Docker containers.
- **Reproducible Environment:** Use Docker Compose to manage the local application and supporting services.
- **Automated Testing:** Validate application and database behaviour through integration tests and CI workflows.
- **Infrastructure as Code:** Maintain Terraform configurations as part of the project's infrastructure-learning and provisioning work.
- **Configuration Management:** Use Ansible for server configuration and provisioning practice.
- **Observability:** Monitor container resource usage with Prometheus, Grafana, and cAdvisor.
- **Secrets Protection:** Keep credentials and environment-specific secrets out of source control.

---

## 3. Key Features

### URL Shortener Service

- Generate short codes for long URLs.
- Support custom short codes where configured.
- Validate submitted destination URLs.
- Redirect visitors to the original destination.
- Support link expiration using an expiration date.
- Prevent duplicate short-code conflicts.

### Analytics

- Record click events when shortened URLs are visited.
- Display link analytics, including lifetime, today's, and recent seven-day click counts.
- Retrieve analytics through the application's API.
- Display analytics information in the application interface.

### DevOps and Testing

- Dockerized application services.
- Docker Compose-based local environment.
- Separate test application and test database.
- Database and HTTP integration testing.
- GitHub Actions workflow for automated validation.
- Persistent Docker volumes for database and monitoring data.

### Monitoring

- Prometheus metrics collection.
- Grafana monitoring dashboard.
- cAdvisor container resource metrics.
- CPU and memory alert rules.
- Email notifications through Grafana.

---

## 4. Architecture Overview

The short.io platform uses a Docker Compose-based architecture. The application, databases, and monitoring services run as separate containers connected through a Docker network.

### Architecture Diagram

```mermaid
flowchart TD
    User([User / Browser])

    subgraph Application["Application Layer"]
        Nginx["Nginx Web Server"]
        PHP["PHP Application"]
        DB[("MySQL Database")]
    end

    subgraph Testing["Integration Testing"]
        TestNginx["Test Nginx :8081"]
        TestPHP["Test PHP"]
        TestDB[("Test MySQL Database")]
    end

    subgraph Monitoring["Monitoring and Observability"]
        CAdvisor["cAdvisor :8082"]
        Prometheus["Prometheus :9090"]
        Grafana["Grafana :3000"]
    end

    User --> Nginx
    Nginx --> PHP
    PHP --> DB

    TestNginx --> TestPHP
    TestPHP --> TestDB

    CAdvisor --> Prometheus
    Prometheus --> Grafana

    Grafana --> Alerts["Email Notifications"]
```

### Application Flow

1. Users access the application through the Nginx web server.
2. Nginx forwards application requests to PHP.
3. PHP processes URL creation, redirects, and analytics requests.
4. MySQL stores URL information and click events.
5. The isolated test environment validates application and database functionality.

### Monitoring Flow

1. cAdvisor collects Docker container resource metrics.
2. Prometheus scrapes and stores the metrics.
3. Grafana queries Prometheus and displays monitoring dashboards.
4. Grafana alert rules monitor CPU and memory usage and send email notifications.

### Deployment Architecture

- Docker Compose manages the local services.
- Docker volumes preserve database and monitoring data.
- Services communicate through the `shortio-network` Docker network.
- AWS deployment is not currently active.
- Kubernetes is not used.

---

## 5. Technology Stack

| Layer | Technology | Purpose |
|---|---|---|
| Frontend | HTML, CSS, JavaScript | User interface and analytics |
| Backend | PHP 8.x | URL shortening, redirects, and APIs |
| Web Server | Nginx | Handles HTTP requests and serves the application |
| Database | MySQL 8.0 | URL and click analytics storage |
| Containerization | Docker | Application containerization |
| Container Management | Docker Compose | Local multi-container orchestration |
| Infrastructure as Code | Terraform | AWS infrastructure definitions and provisioning practice |
| Configuration Management | Ansible | Server provisioning and configuration practice |
| CI/CD | GitHub Actions | Automated testing and validation |
| Metrics Collection | Prometheus | Metrics collection and querying |
| Monitoring | Grafana | Dashboards and alerting |
| Container Metrics | cAdvisor | Container CPU, memory, and network metrics |

---

## 6. Project Directory Structure

The following is a high-level view of the project. The exact files may change as development continues.

```text
short.io/
├── .github/
│   └── workflows/          # GitHub Actions workflows
├── app/                    # PHP application source
│   ├── api/                # Application API endpoints
│   └── public/             # Web-accessible application files
├── ansible/                # Ansible configuration and playbooks
├── docker/                 # Docker-related configuration
│   ├── nginx/              # Nginx configuration
│   └── php/                # PHP container configuration
├── monitoring/             # Prometheus configuration and monitoring files
├── terraform/              # Terraform infrastructure configuration
├── docker-compose.yml      # Local multi-container environment
├── .env.example            # Example environment variables
├── .gitignore              # Files excluded from Git
├── composer.json           # PHP dependency configuration
└── README.md               # Project documentation
```

---

## 7. Secrets and Security Policy

To protect application and infrastructure credentials:

1. **Never Commit Secrets:** Passwords, API tokens, `.env` files, private keys, and cloud credentials must not be committed to version control.
2. **Environment Variables:** Store local environment-specific settings in `.env` and provide a safe `.env.example` without real credentials.
3. **Git Ignore:** Ensure `.env`, private keys, Terraform state files, and other sensitive files are excluded through `.gitignore`.
4. **Terraform State:** Treat Terraform state files as sensitive because they may contain infrastructure details or secrets.
5. **Least Privilege:** Use appropriately scoped permissions when configuring cloud resources.
6. **Credential Rotation:** If a credential is exposed, revoke or rotate it and update the local environment securely.

Never place real passwords, access keys, SMTP app passwords, or tokens in this README.

---

## 8. Integration Testing

The short.io project includes an isolated integration-testing environment using Docker Compose.

### Test Environment

| Component | Configuration |
|---|---|
| Main application | `http://localhost:8080` |
| Test application | `http://localhost:8081` |
| Main database | MySQL 8.0 |
| Test database | Separate MySQL test database |
| Backend | PHP |
| Web server | Nginx |

### Verified Tests

- URL creation through the HTTP API.
- Short-code lookup.
- Duplicate short-code protection.
- HTTP 302 redirection.
- Click event tracking.
- Analytics API retrieval.
- Database-level expired URL detection.

### Recorded Test Results

- Database integration tests: 5 passed.
- HTTP URL creation: Passed.
- HTTP redirection: Passed.
- HTTP analytics retrieval: Passed.
- Click tracking: Passed.

### Run Database Integration Tests

```powershell
docker compose run --rm --no-deps php php /var/www/html/tests/integration.php
```

### Start the Test Environment

```powershell
docker compose up -d test-db php-test nginx-test
```

The test database is isolated from the main application database. The integration test script is designed to roll back its test records.

---

## 9. Monitoring and Observability

The short.io project uses Prometheus and Grafana for container monitoring, metrics visualization, and email-based alert notifications.

### Monitoring Stack

| Component | Purpose | Local Port |
|---|---|---:|
| Prometheus | Metrics collection and querying | 9090 |
| Grafana | Monitoring dashboards and alerts | 3000 |
| cAdvisor | Container resource metrics | 8082 |

### Grafana Dashboard

The `short.io Monitoring Dashboard` includes:

- Container CPU Usage
- Container Memory Usage
- Network Receive Traffic
- Network Transmit Traffic
- Active Containers

### Alerting Configuration

**ShortIO-High-CPU**

- CPU threshold: Above 80%.
- Pending period: 5 minutes.
- Evaluation interval: 1 minute.

**ShortIO-High-Memory**

- Memory threshold: Above 80%.
- Evaluation interval: 1 minute.

### Email Notifications

- Grafana contact point: `shortio-alerts`.
- Gmail SMTP integration.
- Test notifications successfully received.
- CPU and memory alert notifications configured.

### Docker Compose Environment

The local environment runs multiple services using Docker Compose, including the application, MySQL databases, Prometheus, Grafana, and cAdvisor.

Persistent Docker volumes protect application databases and monitoring data.

### Security Practices

- Store SMTP credentials in `.env`.
- Keep `.env` excluded from Git.
- Never commit passwords, API keys, or cloud credentials.
- Preserve persistent database volumes during container maintenance.

---

## 10. Current Implementation Status

| Area | Status |
|---|---|
| PHP URL shortener | Implemented |
| MySQL database integration | Implemented |
| URL expiration support | Implemented |
| Click tracking and link analytics | Implemented |
| Docker Compose environment | Implemented |
| Separate integration-test environment | Implemented |
| Automated CI testing | Implemented |
| Prometheus metrics collection | Implemented |
| Grafana dashboard | Implemented |
| CPU and memory alerting | Implemented |
| Email notifications | Tested successfully |
| Terraform AWS configuration | Project work in progress; AWS deployment not active |
| Ansible configuration | Project work / configuration practice |
| Kubernetes | Not used |

### Current Deployment Scope

The project is currently developed and tested locally using Docker Compose. AWS deployment is not currently part of the active implementation. Kubernetes is not used.
