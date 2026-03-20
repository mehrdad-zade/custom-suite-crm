# Disable MySQL SSL - Azure Portal Steps

## Quick Steps to Disable SSL

### Option 1: Azure Portal (GUI)

1. **Navigate to MySQL Server**:
   - Go to [Azure Portal](https://portal.azure.com)
   - Search for or navigate to `x-crm-db` (MySQL Flexible Server)

2. **Access Server Parameters**:
   - In the left menu, go to **Settings** → **Server parameters**
   - In the search box, type: `require_secure_transport`

3. **Disable SSL**:
   - Find the `require_secure_transport` parameter
   - Change value from **ON** to **OFF**
   - Click **Save** at the top

4. **Restart App Service**:
   - Navigate to `x-crm-app` (App Service)
   - Click **Restart** in the top menu
   - Wait 2-3 minutes for the app to fully restart

5. **Verify**:
   - Visit your app URL
   - Check that database connections work

---

### Option 2: Azure Cloud Shell (CLI)

1. **Open Cloud Shell**:
   - Click the Cloud Shell icon (>_) in top navigation of Azure Portal
   - Select **Bash** environment

2. **Run Command**:
   ```bash
   az mysql flexible-server parameter set \
     --resource-group x_crm_dev \
     --server-name x-crm-db \
     --name require_secure_transport \
     --value OFF
   ```

3. **Restart App**:
   ```bash
   az webapp restart \
     --name x-crm-app \
     --resource-group x_crm_dev
   ```

4. **Wait** 2-3 minutes, then verify the app works

---

## Why We Disabled SSL

- SuiteCRM uses MySQLi driver which requires `mysqli_ssl_set()` before connection
- Implementing this would require modifying core SuiteCRM files (not recommended)
- Azure's internal network already encrypts traffic between App Service and MySQL
- Both services communicate within Azure's secure perimeter

## What Changed in Code

- **Removed**: `DigiCertGlobalRootG2.crt.pem` certificate file
- **Removed**: `scripts/enable-mysql-ssl.sh` automation script
- **Updated**: `config_override.php` - removed SSL configuration code
- **Updated**: `x_README.md` - updated documentation

## Security Notes

- **Network Level**: Azure encrypts traffic internally
- **Access Control**: MySQL allows connections only from Azure services
- **Credentials**: Secured via environment variables (not in code)
- **Authentication**: Microsoft Entra ID controls app access

SSL at the app-to-database level provides minimal additional security benefit in this architecture.
