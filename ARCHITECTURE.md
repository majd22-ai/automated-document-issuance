# Architecture Document — e-issuance Platform

**Version:** 1.0  
**Based on:** Codebase audit, PROJECT_SPEC.md, FEATURES.md  
**Pattern:** MVC + Service Layer + Policies + Form Requests (Laravel 12)

---

## 1. High-Level Architecture (C4 Context)

```mermaid
C4Context
title System Context — e-issuance Platform

Person(citizen, "Citizen", "Applies for documents, tracks status, manages profile")
Person(employee, "Employee", "Reviews applications, issues documents, manages appointments")
Person(admin, "Admin", "Configures system, manages users/services, runs reports")
Person(postal, "Postal Collector", "Collects fees for identity card pickup")

System(eissuance, "e-issuance Platform", "Laravel 12 — Government document issuance simulation")

System_Ext(xampp, "XAMPP MariaDB 10.4.32", "Primary database")
System_Ext(mailpit, "Mailpit", "Local SMTP catcher (dev)")
System_Ext(sms_sim, "SMS Simulator", "Local OTP log page (dev)")

Rel(citizen, eissuance, "HTTPS (local)", "Web browser")
Rel(employee, eissuance, "HTTPS (local)", "Web browser")
Rel(admin, eissuance, "HTTPS (local)", "Web browser")
Rel(postal, eissuance, "HTTPS (local)", "Web browser")

Rel(eissuance, xampp, "SQL", "Read/Write")
Rel(eissuance, mailpit, "SMTP", "Send emails")
Rel(eissuance, sms_sim, "HTTP", "Log OTP codes")
```

---

## 2. Container Architecture (C4 Container)

```mermaid
C4Container
title Container Diagram — e-issuance Platform

Container(web, "Web Server", "Apache (XAMPP) / PHP-FPM", "Serves HTTP, runs PHP")
Container(laravel, "Laravel Application", "PHP 8.2 / Laravel 12", "MVC + Service Layer + Policies")
ContainerDb(db, "Database", "MariaDB 10.4.32 (InnoDB)", "87 tables, utf8mb4_unicode_ci")
Container(mailpit, "Mailpit", "Go SMTP Server", "Catches emails, web UI :8025")
Container(sms_sim, "SMS Simulator", "Laravel Route + Blade", "Logs OTP codes at /dev/sms-log")
Container(node, "Node/Vite", "Node 18+ / Vite 7", "Builds CSS/JS assets")
Container(chrome, "ChromeDriver", "Chrome 120+", "Runs Dusk browser tests")
Container(playwright, "Playwright", "Chromium", "Runs axe-playwright a11y tests")

Rel(web, laravel, "FastCGI / PHP", "Executes application")
Rel(laravel, db, "PDO / Eloquent", "SQL")
Rel(laravel, mailpit, "SMTP", "Emails")
Rel(laravel, sms_sim, "Internal HTTP", "OTP logging")
Rel(node, laravel, "Vite HMR / Build", "Assets")
Rel(chrome, web, "HTTP", "Dusk tests")
Rel(playwright, web, "HTTP", "A11y tests")
```

---

## 3. Component Architecture (C4 Component — Laravel Internals)

```mermaid
C4Component
title Component Diagram — Laravel Application Core

Container(laravel, "Laravel Application", "PHP 8.2 / Laravel 12", "")

Component(routes, "Routes (web.php)", "338 routes", "Role-based: public, citizen, employee, admin, postal")
Component(controllers, "Controllers (40+)", "HTTP → Service → View", "Auth, ServiceRequest, ApplicationReview, DocumentIssuance, etc.")
Component(services, "Services (30+)", "Business Logic", "IssueDocuments, ServiceEligibility, LostCardWorkflow, MockPaymentGateway, etc.")
Component(models, "Models (87)", "Eloquent ORM", "User, CitizenServiceRequest, CitizenDocument, GovernmentService, etc.")
Component(policies, "Policies & Gates", "Authorization", "Role + per-service permissions (can_review, can_issue, etc.)")
Component(formreq, "Form Requests", "Validation", "RegisterCitizenRequest, SubmitServiceRequest, ReviewDecisionRequest, etc.")
Component(views, "Blade Views (200+)", "Presentation", "Layouts: public, operations, auth. Components: service-banner, workspace-dashboard, etc.")
Component(middleware, "Middleware", "Security, Auth, Rate Limit", "SecurityHeaders, EnsureCitizenDataIsComplete, throttle, role:")
Component(jobs, "Jobs", "Async", "SendCitizenNotificationMail")
Component(commands, "Console Commands", "Maintenance", "DispatchCitizenNotificationMail, NotifyDocumentExpiry, SyncDemoDatabase, etc.")
Component(migrations, "Migrations (60+)", "Schema", "Creates 87 tables, FKs, indexes, JSON columns")
Component(seeders, "Seeders", "Data", "DatabaseSeeder, DemoDataSeeder (planned)")

Rel(routes, controllers, "Dispatches to")
Rel(controllers, services, "Uses")
Rel(controllers, formreq, "Validates with")
Rel(controllers, policies, "Authorizes via")
Rel(controllers, views, "Renders")
Rel(services, models, "Persists/Queries")
Rel(models, migrations, "Maps to tables")
Rel(controllers, jobs, "Dispatches")
Rel(commands, services, "Invokes")
```

---

## 4. Key Data Models & Relationships

```mermaid
erDiagram
    USERS ||--o{ CITIZEN_SERVICE_REQUESTS : "submits"
    USERS ||--o{ CITIZEN_DOCUMENTS : "holds"
    USERS ||--o{ CITIZEN_APPOINTMENTS : "books"
    USERS ||--o{ CITIZEN_ATTACHMENTS : "uploads"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_EVENTS : "performs"
    USERS ||--o{ REVIEW_DECISIONS : "makes"
    USERS ||--o{ SERVICE_REVIEW_PERMISSIONS : "has"
    
    GOVERNMENT_SERVICES ||--o{ CITIZEN_SERVICE_REQUESTS : "defines"
    GOVERNMENT_SERVICES ||--o{ CITIZEN_DOCUMENTS : "produces"
    GOVERNMENT_SERVICES ||--o{ SERVICE_REVIEW_PERMISSIONS : "governs"
    
    CITIZEN_SERVICE_REQUESTS ||--o{ CITIZEN_DOCUMENTS : "produces"
    CITIZEN_SERVICE_REQUESTS ||--o{ REVIEW_DECISIONS : "tracked by"
    CITIZEN_SERVICE_REQUESTS ||--o{ CITIZEN_ATTACHMENTS : "has"
    CITIZEN_SERVICE_REQUESTS ||--o{ CITIZEN_APPOINTMENTS : "schedules"
    CITIZEN_SERVICE_REQUESTS ||--o{ REQUEST_CHARGES : "charged"
    CITIZEN_SERVICE_REQUESTS ||--o{ MEDICAL_EXAMINATIONS : "requires"
    CITIZEN_SERVICE_REQUESTS ||--o{ DRIVING_LICENSE_TEST_ATTEMPTS : "tests"
    CITIZEN_SERVICE_REQUESTS ||--o{ INTEGRATION_ATTEMPTS : "verified by"
    CITIZEN_SERVICE_REQUESTS ||--o{ LOST_CARD_CASES : "linked to"
    CITIZEN_SERVICE_REQUESTS ||--o{ IDENTITY_CARD_FORMS : "uses"
    CITIZEN_SERVICE_REQUESTS ||--o{ PASSPORT_APPLICATIONS : "extends"
    
    CITIZEN_DOCUMENTS ||--o| CITIZEN_DOCUMENTS : "renews (prev)"
    CITIZEN_DOCUMENTS ||--o{ DOCUMENT_DELIVERIES : "delivered via"
    CITIZEN_DOCUMENTS ||--o{ DOCUMENT_EVENTS : "audited by"
    CITIZEN_DOCUMENTS ||--o{ DOCUMENT_COPIES : "has copies"
    
    CITIZEN_APPOINTMENTS }|--|| APPOINTMENT_SLOTS : "uses"
    
    REQUEST_CHARGES ||--o{ MOCK_WALLET_PAYMENTS : "paid via"
    
    LOST_CARD_CASES ||--o| MOCK_POLICE_LOSS_REPORTS : "has"
    LOST_CARD_CASES ||--o| MOCK_NEWSPAPER_LOSS_NOTICES : "has"
    
    IDENTITY_CARD_FORMS ||--o{ IDENTITY_VISIT_EVIDENCE : "collects"
    IDENTITY_CARD_FORMS ||--o{ IDENTITY_CARD_ATTESTATIONS : "attested by"
    IDENTITY_CARD_FORMS ||--o{ IDENTITY_ADMINISTRATIVE_DECISIONS : "decided by"
```

---

## 5. Critical Flows — Sequence Diagrams

### 5.1 Citizen Application → Employee Review → Document Issuance

```mermaid
sequenceDiagram
    actor Citizen
    actor Employee
    participant Laravel
    participant DB as MariaDB
    participant Mailpit
    
    Citizen->>Laravel: Submit application (POST /services/{service}/submit)
    Laravel->>DB: Create CitizenServiceRequest (status=submitted)
    Laravel->>DB: Create RequestCharge (status=due)
    Laravel-->>Citizen: Redirect to success page
    
    Employee->>Laravel: View review queue (GET /employee/applications)
    Laravel->>DB: Query requests (filtered by permissions)
    Laravel-->>Employee: Render queue
    
    Employee->>Laravel: Review application (GET /employee/applications/{id}/review)
    Laravel->>DB: Lock request (SELECT ... FOR UPDATE)
    Laravel->>DB: Evaluate eligibility (ServiceEligibility)
    Laravel-->>Employee: Render review page with report
    
    Employee->>Laravel: Accept application (POST /employee/applications/{id}/decisions)
    Laravel->>DB: Update status=accepted, create ReviewDecision
    Laravel->>Mailpit: Queue notification (document ready for issuance)
    Laravel-->>Employee: Redirect with status
    
    Employee->>Laravel: Issue document (POST /employee/issuance/{id})
    Laravel->>DB: Lock request + check ApprovalReadiness
    Laravel->>DB: Generate document number, create CitizenDocument
    Laravel->>DB: Generate PDF (mPDF), store copy
    Laravel->>DB: Create DocumentDelivery (status=ready)
    Laravel->>Mailpit: Queue notification (document issued)
    Laravel-->>Employee: Redirect to document detail
    
    Citizen->>Laravel: Download PDF (GET /citizen/documents/{id}/download)
    Laravel->>DB: Verify ownership, serve PDF
    Laravel-->>Citizen: PDF file
    
    Citizen->>Laravel: Verify on public portal (POST /verify)
    Laravel->>DB: Lookup by token/number
    Laravel-->>Citizen: Show status + expiry
```

### 5.2 Lost Card Replacement Flow

```mermaid
sequenceDiagram
    actor Citizen
    actor Employee
    participant Laravel
    participant DB
    
    Citizen->>Laravel: Report lost card (POST /citizen/lost-cards)
    Laravel->>DB: Create LostCardCase (status=reported)
    Laravel-->>Citizen: Show case reference
    
    Citizen->>Laravel: Upload police report (police report step)
    Laravel->>DB: Create MockPoliceLossReport, link to case
    Laravel-->>Citizen: Confirm uploaded
    
    Citizen->>Laravel: Upload newspaper notice (newspaper step)
    Laravel->>DB: Create MockNewspaperLossNotice, link to case
    Laravel-->>Citizen: Confirm uploaded
    
    Citizen->>Laravel: Submit replacement request (OTP verification)
    Laravel->>DB: Verify OTP, create CitizenServiceRequest (identity-lost)
    Laravel-->>Citizen: Redirect to payment
    
    Citizen->>Laravel: Pay via mock wallet (OTP → verify)
    Laravel->>DB: Create MockWalletPayment (status=success)
    Laravel->>DB: Update RequestCharge (status=paid)
    Laravel-->>Citizen: Payment confirmed
    
    Employee->>Laravel: Review replacement request
    Laravel->>DB: Verify loss case confirmed, payment paid
    Laravel->>DB: Accept → Issue document (replacement=true)
    Laravel->>DB: Mark previous card superseded
    Laravel-->>Employee: Document issued
    
    Citizen->>Laravel: Download replacement PDF
```

---

## 6. Security Architecture

```mermaid
graph TD
    A[Incoming Request] --> B[SecurityHeaders Middleware]
    B --> C{CSP + HSTS + X-Frame + Referrer-Policy + Permissions-Policy}
    C --> D[Rate Limiting (throttle middleware)]
    D --> E[Authentication (web + postal guards)]
    E --> F[Authorization (Policies + Gates + Role Middleware)]
    F --> G[FormRequest Validation]
    G --> H[Service Layer (Business Logic)]
    H --> I[Eloquent ORM (Parameterized Queries)]
    I --> J[MariaDB (InnoDB, FK Constraints)]
    
    K[File Upload] --> L[ValidateAttachmentFile Service]
    L --> M[MIME + Size + Extension + Magic Bytes]
    M --> N[SHA256 Hash + Obfuscated Storage Path]
    N --> O[Attachment Review (approve/reject)]
    
    P[PDF Generation] --> Q[mPDF with Tagged Output]
    Q --> R[SetTagged + Metadata + Alt Text]
    
    S[Audit Trail] --> T[AuditEvent Model + AuditTrail Service]
    T --> U[Log: actor, action, subject, changes, timestamp]
```

---

## 7. Deployment Architecture (Local)

```mermaid
graph LR
    subgraph "Developer Machine"
        A[XAMPP Control Panel] --> B[Apache + MariaDB]
        B --> C[Database: e_issuance]
        D[Mailpit] --> E[SMTP :1025 / UI :8025]
        F[SMS Simulator] --> G[Route /dev/sms-log]
        H[Node/Vite] --> I[Build Assets]
        J[PHP] --> K[Laravel App]
        K --> B
        K --> D
        K --> F
        L[ChromeDriver] --> M[Dusk Tests]
        N[Playwright] --> O[A11y Tests]
    end
    
    subgraph "Setup Script"
        P[setup-demo.bat/.sh] --> Q[composer install]
        Q --> R[cp .env.example .env]
        R --> S[php artisan key:generate]
        S --> T[Start MariaDB]
        T --> U[Create DB e_issuance]
        U --> V[php artisan migrate --seed]
        V --> W[npm ci && npm run build]
        W --> X[php artisan serve]
    end
```

---

## 8. Technology Decisions (ADR-Style)

| Decision | Rationale | Alternatives Considered |
|----------|-----------|-------------------------|
| **Laravel 12 + Blade** | Team expertise, rapid dev, built-in auth/validation/queue/mail | Vue/React/Inertia (overkill), Symfony (steeper) |
| **MariaDB 10.4 via XAMPP** | Local dev standard, zero config, matches production MySQL | PostgreSQL (not required), SQLite (dev only) |
| **Tailwind CSS v4 + Vite** | Utility-first, small bundle, JIT, Laravel integration | Bootstrap (larger), plain CSS (slower) |
| **Alpine.js (NPM)** | Lightweight reactivity for forms, no build step beyond Vite | Vue (overkill), vanilla JS (more code) |
| **mPDF (dompdf)** | Arabic RTL support, PDF/A, tagged output | wkhtmltopdf (external binary), TCPDF (older) |
| **Laravel Dusk** | Native Laravel integration, real Chrome, auth helpers | Playwright (separate), Cypress (JS-only) |
| **axe-playwright** | Real browser a11y, catches dynamic content | @axe-core/cli (no JS), pa11y (similar) |
| **Larastan Level 5** | High confidence static analysis, Laravel-aware | Psalm (less Laravel support), PHPStan base |
| **Mailpit** | Zero-config SMTP catcher, web UI, no external deps | Mailhog (older), real SMTP (credentials) |
| **XAMPP MariaDB** | Pre-installed, familiar, matches production | Docker (excluded), standalone MySQL (extra install) |

---

## 9. File Structure (Key Directories)

```
e-issuance/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # 40+ controllers by role
│   │   ├── Middleware/           # SecurityHeaders, Role, Throttle
│   │   ├── Requests/             # FormRequests (validation)
│   │   └── Resources/            # API resources (minimal)
│   ├── Models/                   # 87 Eloquent models
│   ├── Services/                 # 30+ business logic services
│   │   ├── Issuance/             # IssueDocuments, ManageDocuments, etc.
│   │   ├── Review/               # ApprovalReadiness, ReviewActions, etc.
│   │   ├── Identity/             # IdentityJourney, InitialIdentityReview
│   │   ├── Payment/              # MockPaymentGateway, RequestCharges
│   │   ├── Notifications/        # CitizenUpdates, OperationalNotifications
│   │   ├── Pdf/                  # PdfGenerator, Templates, Renderers
│   │   └── ...
│   ├── Policies/                 # Authorization policies
│   ├── Contracts/                # Interfaces (IntegrationProvider, etc.)
│   ├── Enums/                    # PHP 8.1 enums (Status, RequirementState)
│   ├── Jobs/                     # Async jobs
│   ├── Console/Commands/         # Artisan commands
│   └── Exceptions/               # Custom exceptions
├── database/
│   ├── migrations/               # 60+ migration files
│   ├── seeders/                  # DatabaseSeeder, DemoDataSeeder
│   ├── factories/                # Model factories
│   └── schema.sql                # MySQL schema export
├── resources/
│   ├── views/                    # 200+ Blade templates
│   │   ├── layouts/              # public, operations, auth
│   │   ├── components/           # Reusable UI components
│   │   ├── citizen/              # Citizen portal views
│   │   ├── employee/             # Employee portal views
│   │   ├── admin/                # Admin portal views
│   │   ├── postal/               # Postal collector views
│   │   ├── documents/            # PDF templates + copies
│   │   └── ...
│   ├── css/                      # Source CSS (design-system, portal-theme, etc.)
│   ├── js/                       # Source JS (app.js, Alpine components)
│   └── lang/                     # (Future: translations)
├── routes/
│   └── web.php                   # 338 routes (single file, role-grouped)
├── tests/
│   ├── Feature/                  # 40+ feature tests
│   ├── Integration/              # 8 concurrency tests
│   ├── Unit/                     # 1 unit test
│   └── Support/                  # Test helpers/workers
├── config/                       # Laravel config files
├── public/                       # Built assets + storage symlink
├── storage/                      # Logs, framework, attachments, app
├── .env.example                  # Template with MariaDB + Mailpit
├── setup-demo.bat / setup-demo.sh
├── vite.config.js
├── phpunit.xml
├── composer.json
└── package.json
```

---

## 10. Scalability & Future Production Considerations

| Area | Current (Demo) | Production Target |
|------|----------------|-------------------|
| **Database** | MariaDB 10.4 single instance | MariaDB/MySQL cluster, read replicas |
| **Queue** | `database` driver | Redis + Horizon |
| **Cache** | `database` driver | Redis Cluster |
| **Files** | Local `attachments` disk | S3/MinIO + CDN |
| **Mail** | Mailpit (dev) | Mailgun/SendGrid/AWS SES |
| **SMS** | Simulator page | Twilio/Vonage/Unifonic |
| **Sessions** | `database` driver | Redis |
| **Monitoring** | Laravel logs | Sentry + Prometheus + Grafana |
| **CI/CD** | Local scripts | GitHub Actions / GitLab CI |
| **Search** | SQL `LIKE` | Meilisearch / Elasticsearch |
| **Real-time** | Polling (notifications) | Laravel Reverb / Pusher |

---

*This architecture document reflects the current codebase state and approved decisions. It will be updated as implementation phases complete.*