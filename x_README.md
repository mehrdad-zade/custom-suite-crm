# x SuiteCRM - Development & Deployment Guide

This document contains x-specific information for developing and deploying the customized SuiteCRM application.

## Project Services

- **x GitHub Repository**: [https://github.com/x-Corp/x-crm.git](https://github.com/x-Corp/x-crm.git)
- **Based On OpenSource**: [SuiteCRM v7.15.0 Open Source](https://github.com/SuiteCRM/SuiteCRM/tree/v7.15.0)
- **Database**: Azure MySQL Flexible Server
- **App Hosting**: Azure App Service Plan (Web Apps)

## Solution Architecture

```mermaid
%%{init: {'theme':'base', 'themeVariables': { 'primaryColor':'#fff','primaryTextColor':'#000','primaryBorderColor':'#000','lineColor':'#000','secondaryColor':'#fff','tertiaryColor':'#fff','clusterBkg':'#fff','clusterBorder':'#000'}}}%%
graph TB
    subgraph "GitHub"
        A[x CRM Repository<br/>x-crm.git]
        B[GitHub Actions<br/>CI/CD Workflows]
    end

    subgraph "Azure - DEV Environment"
        subgraph "Identity & Access"
            C[Microsoft Entra ID]
            D[App Registration<br/>x-crm-dev]
            E[Security Group<br/>x-crm-users-dev]
            F[Enterprise Application<br/>x-crm-dev]
        end

        subgraph "App Service Plan"
            G[App Service<br/>x-crm-app-*.azurewebsites.net]
            H[App Service Authentication<br/>Easy Auth]
        end

        subgraph "Data Layer"
            I[Azure MySQL Flexible Server<br/>x-crm-db]
            J[SuiteCRM Database<br/>utf8mb4_general_ci]
        end
    end

    subgraph "Users"
        K[Authorized Users<br/>x Corp Employees]
    end

    A -->|Git Push| B
    B -->|Deploy| G
    K -->|1. Access App| G
    G -->|2. Redirect to Login| H
    H -->|3. Authenticate| C
    C -->|4. Validate App| D
    C -->|5. Check Membership| E
    E -->|6. Verify Assignment| F
    F -->|7. Return Token| H
    H -->|8. Allow Access| G
    G -->|9. Query Data| I
    I -->|10. Return Data| J
    J -->|11. Response| G
    G -->|12. Render UI| K

    style C fill:#FFFFFF,stroke:#000,stroke-width:2px
    style D fill:#FFFFFF,stroke:#000,stroke-width:2px
    style E fill:#FFFFFF,stroke:#000,stroke-width:2px
    style F fill:#FFFFFF,stroke:#000,stroke-width:2px
    style G fill:#FFFFFF,stroke:#000,stroke-width:2px
    style H fill:#FFFFFF,stroke:#000,stroke-width:2px
    style I fill:#FFFFFF,stroke:#000,stroke-width:2px
    style J fill:#FFFFFF,stroke:#000,stroke-width:2px
    style A fill:#FFFFFF,stroke:#000,stroke-width:2px
    style B fill:#FFFFFF,stroke:#000,stroke-width:2px
    style K fill:#FFFFFF,stroke:#000,stroke-width:2px
```

## x Development Workflow

This repository is a fork of the upstream SuiteCRM project with custom x modifications. We maintain two main branches:

- **x_dev**: Active development branch with x-specific customizations
- **x_prd**: Production branch containing stable, tested changes

### Syncing with Upstream Open Source

To sync `x_dev` with the latest upstream changes from the open source SuiteCRM master branch:

```bash
# 1. Switch to the master branch and pull latest upstream changes
git checkout master
git pull origin master

# 2. Switch to x_dev and merge the upstream changes
git checkout x_dev
git merge master

# 3. Resolve any conflicts if they occur
# 4. Test your changes to ensure everything works correctly
```

### Promoting Changes to Production

Once your changes in `x_dev` are tested and ready for production:

```bash
# 1. Switch to the production branch
git checkout x_prd

# 2. Merge changes from x_dev
git merge x_dev

# 3. Push to remote (if applicable)
git push origin x_prd
```

**Note:** Always test thoroughly on `x_dev` before promoting to `x_prd`. Consider using pull requests for code review before merging into production.

---

## Azure Infra Build Guide

### Prerequisites
- Azure subscription
- Azure CLI installed (optional but recommended)
- Git repository with your x customizations
   - modify the code by adding config_override.php to handle XSRF per environment
- GitHub workflow - CICD

### Step 1: Create Azure Resource group

1. DEV: https://portal.azure.com/#resource/subscriptions/11c0d171-ddef-4360-beab-16fae41da859/resourceGroups/x_crm_dev
2. PRD: ???

### Step 2: Create Azure Database for MySQL

1. Navigate to Azure Portal > Create a resource > Azure Database for MySQL Flexible Server
2. Configure the following:
   - **Server name**: `x-crm-db` (must be globally unique)
   - **Region**: Choose closest to your users
   - **MySQL version**: 8.0 (recommended)
   - **Compute + storage**: 
     - Start with B1ms (1-2 vCores, 2GiB RAM) for testing
     - B2s or higher for production
   - **Authentication**: MySQL authentication
   - **Admin username**: `suitecrm_admin`
   - **Password**: Create a strong password

3. **Networking**:
   - Public access: Select "Allow public access from any Azure service within Azure to this server"

4. **Settings > server parameters**:
   - require_secure_transport : OFF
   - SAVE
   - WHY? SuiteCRM uses the MySQLi driver which requires special SSL configuration via `mysqli_ssl_set()` before connection establishment. This would require modifying core SuiteCRM files, which is not recommended for maintainability.

5. **Create SuiteCRM Database**:
   - Open Azure Cloud Shell from the Portal (click the `>_` icon in the top toolbar) and run:
```bash
# Connect to your MySQL server
mysql -h <db_service_name>.mysql.database.azure.com -u <db_admin_name> -p

# Once connected, run these SQL commands:
CREATE DATABASE suitecrm CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
SHOW DATABASES;

EXIT;

```

### Step 3: Create Azure App Service

1. Create a resource > Web App
2. Configure:
   - **Name**: `x-crm` (becomes x-suitecrm.azurewebsites.net)
   - **Publish**: Code
   - **Runtime stack**: PHP 8.2
   - **Operating System**: Linux (recommended)
   - **Region**: Same as database
   - **Plan**: 
     - B1 Basic or higher for testing
     - P1V2 Premium or higher for production
3. Web app > Settings > Environment Variables
```bash
Name: SITE_URL
Value: https://x-crm-app-dsh0hbg0czfkbyh7.canadacentral-01.azurewebsites.net

Name: ENVIRONMENT
Value: dev
```

### Step 4: Authentication - DEV
   - Entra Id > App Registration:
      - Name : x-crm-dev
      - redirect uri : https://x-crm-app-dsh0hbg0czfkbyh7.canadacentral-01.azurewebsites.net/.auth/login/aad/callback
      - Authentication > Implicit grant and hybrid flows > Check "ID tokens" > Save
      - API permissions > Click the button "Grant admin consent for x Corp" (this can only be done by Azure Admin)
         - the admin with "Consent Privilege" will be added under Entra ID > Enterprise Applications > x-crm-dev > Users and groups
         - if required remove them from there so only the AD group is managed to have access to this app
   - Web App Service > Authentication:
      - Add identity provider
      - provider: Microsoft
      - App registration type: existing
      - App Id: x-crm-dev
      - Secret Expiration 24 month
      - Issuer URL: default
      - Client application requirement: Allow requests only from this application itself
      - Identity requirement: Allow requests from any identity
      - Tenant requirement: Allow requests only from the issuer tenant
      - Token store: checked

### Step 5: Authorization - DEV
   - Entra Id > Groups
      - Click New group
      - Group type: Security
      - Group name: x-crm-users-dev
      - Group description: "Users with access to x CRM Development environment"
      - Membership type: Assigned
      - Owners: Add required employees (just being an owner is not enough to authorize)
      - Members: Click "No members selected" and add required employees
   - Entra Id > Enterprise Applications
      - Search for and click x-crm-dev
      - Go to Users and groups > Add user/group
      - Click None Selected under Users and groups
      - Search for x-crm-users-dev
      - Select it and click Select
      - Click Assign
      - In the same Enterprise application
      - Go to Properties
      - Set Assignment required?: Yes
      - Click Save

### Step 6: Deploy Code to App Service
   - Deployments in DEV and PRD are managed by GitHUb workflow through automatic commits

### Step 7: SuiteCRM
   - Configure DB and App service connections through SuiteCRM UI

## Operation Support 
   - DB Backups
      - by default you can see backups are enabled: MySQL Flexible Server > Settings > Backup and restore
         - Frequency: Daily (full backup) + Transaction logs every 5 minutes
         - Retention: 7 days (default, can extend to 35 days)
         - Storage: Geo-redundant (copies in paired region)
         - RPO: 5 minutes (Recovery Point Objective)
         - RTO: < 1 hour (Recovery Time Objective)
         - Cost: Included in MySQL service cost
      Extend Retention Period
         - MySQL Flexible Server > Settings > Compute + storage
         - Scroll to Backups
         - Change Backup retention period: 30 days
         - Click Save
   - How to Restore from Backup
      - MySQL Flexible Server > Backup and restore
      - Click Restore

