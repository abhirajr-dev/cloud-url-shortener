# Cloud-Based URL Shortener and Analytics Platform

A production-ready, cloud-native URL shortener and real-time analytics platform built with modern DevOps practices, Infrastructure as Code (IaC), container orchestration, automated configuration management, and full-stack observability.

---

## Table of Contents
1. [Project Overview](#1-project-overview)
2. [Project Objectives](#2-project-objectives)
3. [Key Features](#3-key-features)
4. [Architecture Overview](#4-architecture-overview)
5. [Technology Stack](#5-technology-stack)
6. [Project Directory Structure](#6-project-directory-structure)
7. [Secrets & Security Policy](#7-secrets--security-policy)
8. [Planned Implementation Phases](#8-planned-implementation-phases)

---

## 1. Project Overview

The **Cloud-Based URL Shortener and Analytics Platform** is designed to transform long, unwieldy URLs into concise, trackable short links. Beyond link shortening, it captures and aggregates real-time visitor telemetry (clicks, geographic origin, referrers, device/browser metadata). 

The platform is designed from the ground up following production-grade Cloud and DevOps standards:
- Decoupled application architecture (PHP-FPM web backend + Nginx reverse proxy).
- Declarative Infrastructure as Code (IaC) via **Terraform** on AWS.
- Configuration management and provisioning via **Ansible**.
- Multi-container development with **Docker & Docker Compose**.
- Cloud-native container orchestration with **Kubernetes** (local validation via **Minikube**).
- Automated CI/CD pipelines via **GitHub Actions**.
- Continuous observability with **Prometheus** metrics collection and **Grafana** visualization.

---

## 2. Project Objectives

- **High Availability & Scalability**: Ensure high-throughput, low-latency URL redirection capable of scaling horizontally under traffic spikes.
- **Data-Driven Insights**: Capture granular visitor telemetry on every redirect without degrading redirection performance.
- **Reproducible Infrastructure**: Eliminate manual cloud configuration by provisioning all AWS resources (VPC, EC2, RDS, IAM, S3) with Terraform.
- **Automated Host & App Provisioning**: Automate server hardening, dependency installation, and runtime configuration using Ansible playbooks.
- **Zero-Secret Repository**: Enforce strict isolation of credentials, keys, and environment-specific state files from source control.
- **Continuous Integration & Delivery**: Enable automated code validation, container builds, and deployment workflows using GitHub Actions.
- **Comprehensive Observability**: Provide full visibility into system health, traffic volume, latency, and error rates via Prometheus and Grafana.

---

## 3. Key Features

### URL Shortener Service
- **Base62 Encoding Engine**: High-performance algorithmic alias generation with collision detection and duplicate handling.
- **Custom Slugs**: Support for user-defined custom aliases.
- **Link Lifecycle Management**: Link expiration dates, status toggling (active/disabled), and target destination updates.
- **Validation & Sanitization**: URL structure validation and safety checks to prevent malicious redirect targets.

### Analytics & Telemetry Engine
- **Low-Latency Click Logging**: Fast asynchronous or lightweight synchronous logging on every HTTP 301/302 redirection.
- **Visitor Telemetry Capture**:
  - Total click volume and unique visitor tracking.
  - Timestamped access history.
  - HTTP Referrer domain extraction (Direct, Social, Search, etc.).
  - User-Agent parsing (Browser family/version, Operating System, Device type).
  - Geolocation estimation (Country, City) based on client IP.
- **Interactive Analytics Dashboard**: Responsive, data-rich user interface built with Bootstrap 5 and Chart.js for real-time visualization.

### Cloud & DevOps Features
- **Container Parity**: Consistent runtime environment from local development (Docker Compose) to Kubernetes clusters.
- **Database Resilience**: Managed Amazon RDS MySQL instance deployed across Multi-AZ subnets with automated backups.
- **Self-Healing Deployments**: Kubernetes replica sets, liveness/readiness probes, and ingress routing.
- **Automated Metric Scraping**: Native metrics exposition for Prometheus scraping (Nginx VTS / stub_status, PHP-FPM status, Node Exporter, MySQL Exporter).

---

## 4. Architecture Overview

### Architecture Diagram

```mermaid
flowchart TD
    User([End Users / Web Clients])
    
    subgraph Internet ["Public Internet / Edge"]
        ALB["AWS Application Load Balancer / Ingress"]
    end
    
    subgraph VPC ["AWS Virtual Private Cloud (VPC)"]
        subgraph PublicSubnet ["Public Subnet"]
            NAT["NAT Gateway / Bastion Host"]
        end

        subgraph PrivateAppSubnet ["Private Application Subnet (Compute)"]
            subgraph K8sCluster ["Kubernetes (Minikube locally / AWS)"]
                NginxProxy["Nginx Reverse Proxy & Static Cache"]
                PHPApp1["PHP-FPM Application Pod 1"]
                PHPApp2["PHP-FPM Application Pod 2"]
                Exporters["Prometheus Exporters (Nginx, PHP-FPM, Node)"]
            end
        end

        subgraph PrivateDBSubnet ["Private Database Subnet (Data Layer)"]
            RDS[("Amazon RDS MySQL (Multi-AZ)")]
            S3[("Amazon S3 (Backups & Static Assets)")]
        end
    end

    subgraph Observability ["Monitoring & Observability"]
        Prometheus["Prometheus Server (Metrics Collection)"]
        Grafana["Grafana Dashboards (Telemetry & Alerts)"]
    end

    subgraph Automation ["DevOps Automation & CI/CD"]
        GHA["GitHub Actions (CI/CD Workflows)"]
        TF["Terraform (IaC - VPC, EC2, RDS, IAM, S3)"]
        Ansible["Ansible (Config Management & Hardening)"]
    end

    User -->|HTTP / HTTPS| ALB
    ALB --> NginxProxy
    NginxProxy -->|FastCGI / Port 9000| PHPApp1
    NginxProxy -->|FastCGI / Port 9000| PHPApp2
    PHPApp1 -->|Read / Write URLs & Analytics| RDS
    PHPApp2 -->|Read / Write URLs & Analytics| RDS
    PHPApp1 -.->|Archive / Backups| S3
    
    Prometheus -->|Scrape Metrics| Exporters
    Grafana -->|Query & Visualize| Prometheus

    GHA -->|Trigger IaC Pipeline| TF
    GHA -->|Execute Playbooks| Ansible
    TF -->|Provisions Cloud Resources| VPC
    Ansible -->|Configures Instances & Runtimes| K8sCluster
```

---

## 5. Technology Stack

| Layer | Component | Technologies | Role in Platform |
| :--- | :--- | :--- | :--- |
| **Frontend** | UI & Dashboards | HTML5, CSS3, JavaScript (ES6+), Bootstrap 5 | Clean, responsive interface for link shortening and interactive analytics dashboards. |
| **Backend** | Application Logic | PHP 8.x (PHP-FPM) | Base62 encoding, redirect routing, telemetry logging, and JSON REST API. |
| **Web Server** | Ingress & Reverse Proxy | Nginx | Concurrency handling, FastCGI proxying, static asset delivery, SSL termination. |
| **Database** | Relational Data Store | Amazon RDS MySQL (Local: MySQL 8.0) | Persistent storage for URLs, click logs, visitor metadata, and index management. |
| **Containers** | Packaging & Local Runtime | Docker, Docker Compose | Service containerization and local multi-container development environment. |
| **Orchestration**| Cluster Management | Kubernetes (Minikube locally) | Pod management, service discovery, rolling updates, health checks, scaling. |
| **Cloud Provider**| Infrastructure Hosting | AWS (EC2, VPC, IAM, S3, RDS) | Enterprise-grade cloud networking, compute, storage, security, and database services. |
| **IaC** | Infrastructure as Code | Terraform | Declarative provisioning and lifecycle management of all AWS infrastructure. |
| **Config Mgmt** | Server Provisioning | Ansible | Automated package installation, host configuration, security hardening, and deployments. |
| **CI/CD** | Pipeline Automation | GitHub Actions | Automated linting, test suites, container image building, push to registry, deploy hooks. |
| **Observability**| Metrics & Monitoring | Prometheus & Grafana | Timeseries metric scraping, latency tracking, error rate alerting, and operational dashboards. |

---

## 6. Project Directory Structure

```text
url-shortener/
├── .github/
│   └── workflows/              # GitHub Actions CI/CD pipeline definitions
├── app/                        # Application source code
│   ├── config/                 # Application configuration & database connectors
│   ├── includes/               # Helper utilities (Base62 encoder, telemetry helpers)
│   └── public/                 # Web root directory (Nginx root, index.php, assets)
├── docker/                     # Container definitions
│   ├── nginx/                  # Nginx configuration & custom Dockerfile
│   └── php/                    # PHP-FPM configuration, php.ini & custom Dockerfile
├── ansible/                    # Configuration management playbooks & inventory
├── terraform/                  # Infrastructure as Code (AWS VPC, EC2, RDS, IAM, S3)
├── kubernetes/                 # Kubernetes manifests (deployments, services, configmaps)
├── monitoring/                 # Prometheus scrape configs & Grafana dashboards
├── .env.example                # Safe environment variable template (no credentials)
├── .gitignore                  # Git ignore rules for secrets, state files, and dependencies
└── README.md                   # Project documentation and specifications
```

---

## 7. Secrets & Security Policy

To protect system integrity and comply with security best practices:
1. **Never Commit Secrets**: Passwords, API tokens, `.env` files, private keys (`*.pem`, `*.id_rsa`), and cloud credentials must never enter version control.
2. **Environment Variable Injection**: All sensitive configurations are injected at runtime via environment variables or secret stores (Kubernetes Secrets, AWS Systems Manager / Secrets Manager).
3. **Terraform State Security**: Terraform state files (`*.tfstate`) contain sensitive attributes and are strictly excluded via `.gitignore`. Remote state will be stored in an encrypted S3 bucket with DynamoDB locking.
4. **Least Privilege (IAM)**: Cloud permissions are scoped strictly using AWS IAM roles and policies to minimize blast radius.

---

## 8. Planned Implementation Phases

The platform will be built step by step across structured phases:

- **Phase 1: Project Initialization & Foundation** *(Current)*
  - Establish directory structure, `.gitignore`, `.env.example`, and architecture documentation.
- **Phase 2: Core Application & Database Development**
  - Database schema design (URLs, Click Telemetry).
  - PHP application development (Base62 encoding, redirect engine, analytics logger).
  - Frontend interface with Bootstrap 5 and Chart.js.
- **Phase 3: Containerization (Docker & Docker Compose)**
  - Dockerize PHP-FPM and Nginx.
  - Configure multi-container `docker-compose.yml` with local MySQL.
- **Phase 4: Local Kubernetes Orchestration (Minikube)**
  - Create Kubernetes manifests (Deployments, Services, ConfigMaps, Secrets, Ingress).
  - Verify scaling, self-healing, and health probes in local Minikube cluster.
- **Phase 5: Cloud Infrastructure as Code (AWS & Terraform)**
  - Write modular Terraform configurations for VPC, EC2, RDS MySQL, S3, and IAM.
  - Configure remote state backend and security groups.
- **Phase 6: Configuration Management & Host Provisioning (Ansible)**
  - Develop Ansible playbooks and roles for EC2 hardening and Docker runtime setup.
- **Phase 7: Continuous Integration & Delivery (GitHub Actions)**
  - Implement CI workflows (syntax checks, container image build and push).
  - Implement CD workflows for automated infrastructure and application rollout.
- **Phase 8: Monitoring & Observability (Prometheus & Grafana)**
  - Configure Prometheus scraping for Nginx, PHP-FPM, Node, and MySQL exporters.
  - Build Grafana dashboards for traffic analytics, latency, and system health.
- **Phase 9: Production Hardening, Review & Verification**
  - HTTPS/TLS termination, rate limiting, and zero-secrets verification.
