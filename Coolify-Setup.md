# Voting System - Coolify Deployment Guide

## Overview
This guide helps you deploy the Voting System using Coolify on your VPS at `vms.artsoftech.cloud`.

---

## Prerequisites

✅ **Already Verified:**
- Ubuntu 25.10
- Docker installed
- Coolify running
- Apache on port 8081
- MySQL 8.4.8

✅ **What You Need:**
- SSH access to your VPS
- Coolify dashboard access (usually http://localhost:3000 or your Coolify URL)
- Git repository (GitHub, GitLab, etc.)

---

## Step 1: Prepare Your Project

### Option A: Using Git (Recommended)

1. **Push to Git Repository**
```bash
cd /home/team/tomal/voting
git init
git remote add origin https://github.com/yourusername/voting-system.git
git add .
git commit -m "Initial voting system commit"
git push -u origin main
```

### Option B: Manual Upload
Via SCP or FTP, upload the project files to your VPS.

---

## Step 2: Add Project to Coolify

### 1. Access Coolify Dashboard
Open: `https://vms.artsoftech.cloud` (or your Coolify URL)

### 2. Create New Project
- Click **"New Project"**
- Enter project name: `Voting System`
- Select resource/server

### 3. Add Application

**Method A: From Git Repository**
1. Click **"Add Application"**
2. Select **"Docker"** or **"HTTP"**
3. Fill in:
   - **Name:** `voting-system`
   - **Git Repository:** `https://github.com/yourusername/voting-system.git`
   - **Branch:** `main`
   - **Build Pack:** `Dockerfile`

**Method B: From Coolify Repository**
1. Click **"Add Application"**
2. Select existing repository
3. Link to your voting-system project

### 4. Configure Environment

In Coolify dashboard, go to **Application Settings > Environment Variables**

Add these variables:

```env
DB_HOST=voting-db
DB_PORT=3306
DB_NAME=voting
DB_USER=voting
DB_PASS=Voting@12345
APP_URL=https://vms.artsoftech.cloud
APP_ENV=production
APP_DEBUG=false
```

---

## Step 3: Add Database Service

### 1. In Coolify, Create Database
- Click **"Add Service"** > **"Database"**
- Select **"MySQL 8.4"**
- Configure:
  - **Name:** `voting-db`
  - **Root Password:** `Voting@12345`
  - **Database Name:** `voting`
  - **Database User:** `voting`
  - **Database Password:** `Voting@12345`

### 2. Connect to Application
- Link the database service to your voting-system application
- Verify connection in logs

---

## Step 4: Configure Domain

### 1. Add Domain in Coolify
- Go to Application > Domains
- Click **"Add Domain"**
- Enter: `vms.artsoftech.cloud`

### 2. Enable SSL/HTTPS
- Check **"Enable SSL"**
- Select **"Let's Encrypt"** (or existing cert)
- Coolify will auto-generate certificate

### 3. Enable Reverse Proxy
- Coolify will automatically configure reverse proxy
- Maps `https://vms.artsoftech.cloud` to your Docker container

---

## Step 5: Deploy

### 1. Trigger Deployment
In Coolify dashboard:
- Click application name
- Click **"Deploy"** button
- Monitor logs during deployment

### 2. Watch Logs
```
✓ Pulling latest code
✓ Building Docker image
✓ Starting containers
✓ Running health checks
✓ Access application
```

### 3. Verify Deployment
Open: `https://vms.artsoftech.cloud`

Login with:
- **Username:** `admin`
- **Password:** `admin`

---

## Step 6: Post-Deployment

### 1. Verify Services
```bash
# SSH into VPS
ssh -i ~/.ssh/team_vps team@156.67.219.142

# Check running containers
docker ps

# Check logs
docker logs voting-system
docker logs voting-mysql
```

### 2. Test Database Connection
```bash
docker exec voting-mysql mysql -u voting -p -e "SHOW DATABASES;"
# Enter password: Voting@12345
```

### 3. Check Application
- Homepage: `https://vms.artsoftech.cloud`
- Login: `https://vms.artsoftech.cloud/login.php`
- Slip Management: `https://vms.artsoftech.cloud/slip.php`
- Ballot Management: `https://vms.artsoftech.cloud/ballot.php`

---

## Step 7: Backup Configuration

### 1. Enable Automatic Backups in Coolify
- Go to Application Settings
- Enable **"Automatic Backups"**
- Set frequency: Daily

### 2. Database Backups
```bash
# Manual backup
docker exec voting-mysql mysqldump -u voting -p voting > voting_backup_$(date +%Y%m%d).sql

# Restore from backup
docker exec -i voting-mysql mysql -u voting -p < voting_backup.sql
```

---

## Troubleshooting

### Application Won't Start
1. Check logs: `docker logs voting-system`
2. Verify database connection
3. Check file permissions
4. Restart: `docker restart voting-system`

### Database Connection Failed
```bash
# Verify database is running
docker ps | grep mysql

# Test connection inside container
docker exec voting-system mysql -h voting-db -u voting -p -e "SHOW DATABASES;"
```

### SSL Certificate Issues
1. Check certificate expiration: `docker exec voting-system curl -vI https://vms.artsoftech.cloud`
2. Renew manually: In Coolify, go to Domains > Renew SSL
3. Check logs: `/var/log/letsencrypt/`

### Port Already in Use
```bash
# Find service using port 8081
sudo lsof -i :8081

# Kill if needed
sudo kill -9 <PID>
```

---

## Production Security Checklist

- ✅ Change admin password after first login
- ✅ Set up firewall rules
- ✅ Enable automatic backups
- ✅ Configure log rotation
- ✅ Set up monitoring/alerts
- ✅ Regular security updates
- ✅ Database encryption
- ✅ Session security cookies configured

---

## Maintenance

### Update Application
1. Push changes to Git
2. In Coolify, click **"Redeploy"**
3. Monitor deployment logs
4. Verify changes live

### Monitor Resources
```bash
# Check container stats
docker stats voting-system voting-mysql

# View disk usage
df -h
```

### View Logs
```bash
docker logs -f voting-system          # Application logs
docker logs -f voting-mysql           # Database logs
```

---

## Support & Documentation

- **Coolify Docs:** https://coolify.io/docs
- **Docker Docs:** https://docs.docker.com
- **MySQL Docs:** https://dev.mysql.com/doc
- **Apache Docs:** https://httpd.apache.org/docs

---

## Next Steps

1. ✅ Push project to Git
2. ✅ Add to Coolify dashboard
3. ✅ Configure environment variables
4. ✅ Set up database service
5. ✅ Configure domain & SSL
6. ✅ Deploy application
7. ✅ Test access
8. ✅ Set up backups
9. ✅ Monitor performance

**Your voting system is ready for production!** 🚀
