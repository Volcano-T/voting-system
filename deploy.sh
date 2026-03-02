#!/bin/bash

# Voting System Deployment Script
# Deploy files to vms.artsoftech.cloud

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration - UPDATE THESE VALUES
SERVER_USER="your_username"
SERVER_HOST="vms.artsoftech.cloud"
SERVER_PATH="/var/www/voting"
REMOTE_PORT="22"

echo -e "${YELLOW}=== Voting System Deployer ===${NC}"
echo "Target: ${SERVER_USER}@${SERVER_HOST}"
echo "Path: ${SERVER_PATH}"
echo ""

# Check if SSH key is available
if [ ! -f ~/.ssh/id_rsa ]; then
    echo -e "${RED}Error: SSH key not found (~/.ssh/id_rsa)${NC}"
    echo "Please set up your SSH key first."
    exit 1
fi

# Confirm deployment
read -p "Proceed with deployment? (y/n) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    echo "Deployment cancelled."
    exit 0
fi

echo -e "${YELLOW}Creating backup on remote server...${NC}"
ssh -p ${REMOTE_PORT} ${SERVER_USER}@${SERVER_HOST} "cp -r ${SERVER_PATH} ${SERVER_PATH}.backup.$(date +%Y%m%d_%H%M%S)" 2>/dev/null || true

echo -e "${YELLOW}Uploading files...${NC}"

# Exclude files/folders that shouldn't be deployed
rsync -avz \
    --rsh="ssh -p ${REMOTE_PORT}" \
    --exclude='.env' \
    --exclude='.git' \
    --exclude='node_modules' \
    --exclude='*.log' \
    --exclude='.DS_Store' \
    --exclude='deploy.sh' \
    --exclude='README_DEPLOY.md' \
    ./ ${SERVER_USER}@${SERVER_HOST}:${SERVER_PATH}/

if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Files uploaded successfully${NC}"
    
    echo -e "${YELLOW}Setting permissions...${NC}"
    ssh -p ${REMOTE_PORT} ${SERVER_USER}@${SERVER_HOST} "chmod -R 755 ${SERVER_PATH}"
    ssh -p ${REMOTE_PORT} ${SERVER_USER}@${SERVER_HOST} "chmod -R 644 ${SERVER_PATH}/*.{php,css,html,md} 2>/dev/null || true"
    ssh -p ${REMOTE_PORT} ${SERVER_USER}@${SERVER_HOST} "chmod 755 ${SERVER_PATH}/*.php 2>/dev/null || true"
    
    echo -e "${GREEN}✓ Permissions set${NC}"
    echo -e "${GREEN}✓ Deployment complete!${NC}"
else
    echo -e "${RED}✗ Deployment failed${NC}"
    exit 1
fi
