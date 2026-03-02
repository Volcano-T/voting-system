#!/bin/bash

# Voting System - Coolify Deployment Script
# This script helps deploy your voting system using Coolify

set -e

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
PROJECT_NAME="voting-system"
GIT_REPO="${GIT_REPO:-}"
COOLIFY_URL="${COOLIFY_URL:-https://vms.artsoftech.cloud}"
VPS_HOST="${VPS_HOST:-156.67.219.142}"
VPS_USER="${VPS_USER:-team}"
SSH_KEY="${SSH_KEY:-~/.ssh/team_vps}"

echo -e "${BLUE}╔═══════════════════════════════════════╗${NC}"
echo -e "${BLUE}║  Voting System - Coolify Deployer    ║${NC}"
echo -e "${BLUE}╚═══════════════════════════════════════╝${NC}"
echo ""

# Function to print sections
print_section() {
    echo -e "${YELLOW}▶ $1${NC}"
}

# Function to print success
print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

# Function to print error
print_error() {
    echo -e "${RED}✗ $1${NC}"
}

# Step 1: Verify Prerequisites
print_section "Verifying Prerequisites..."

if ! command -v docker &> /dev/null; then
    print_error "Docker not found. Please install Docker."
    exit 1
fi
print_success "Docker installed"

if ! command -v git &> /dev/null; then
    print_error "Git not found. Please install Git."
    exit 1
fi
print_success "Git installed"

# Step 2: Build Docker Image
print_section "Building Docker Image..."

docker build -t voting-system:latest .
if [ $? -eq 0 ]; then
    print_success "Docker image built successfully"
else
    print_error "Failed to build Docker image"
    exit 1
fi

# Step 3: Test Docker Compose
print_section "Testing Docker Compose..."

docker-compose config > /dev/null
if [ $? -eq 0 ]; then
    print_success "Docker Compose configuration is valid"
else
    print_error "Invalid Docker Compose configuration"
    exit 1
fi

# Step 4: Start Containers (Optional)
echo ""
read -p "Do you want to start containers locally to test? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    print_section "Starting containers..."
    docker-compose up -d
    
    echo -e "${YELLOW}Waiting for services to start...${NC}"
    sleep 10
    
    # Check if containers are running
    if docker ps | grep -q voting-system; then
        print_success "Containers started successfully"
        echo -e "${BLUE}Access application at: http://localhost:8081${NC}"
        echo -e "${BLUE}Press Enter to stop containers and continue with VPS deployment${NC}"
        read
        docker-compose down
    else
        print_error "Containers failed to start. Check logs with: docker-compose logs"
    fi
fi

# Step 5: Prepare for VPS Deployment
print_section "Preparing for VPS Deployment..."

if [ -z "$GIT_REPO" ]; then
    echo -e "${YELLOW}To deploy to VPS via Coolify, you need to push to Git first.${NC}"
    echo -e "${YELLOW}Enter your Git repository URL (or press Enter to skip):${NC}"
    read -p "Git Repository URL: " GIT_REPO
fi

if [ -n "$GIT_REPO" ]; then
    print_section "Verifying Git repository..."
    
    # Check if git remote exists
    if ! git remote get-url origin &> /dev/null; then
        git remote add origin "$GIT_REPO"
        print_success "Added Git remote"
    fi
    
    # Ensure all files are committed
    if ! git diff-index --quiet HEAD --; then
        print_error "Uncommitted changes found. Please commit first:"
        echo "  git add ."
        echo "  git commit -m 'Voting system ready for Coolify deployment'"
        echo "  git push origin main"
        exit 1
    fi
    
    print_success "Git repository is clean"
    
    # Push to repository
    echo -e "${YELLOW}Pushing to Git repository...${NC}"
    git push origin main || git push origin master
    if [ $? -eq 0 ]; then
        print_success "Code pushed to Git repository"
    else
        print_error "Failed to push to Git. Check your credentials."
    fi
fi

# Step 6: Deployment Instructions
echo ""
echo -e "${BLUE}╔═══════════════════════════════════════╗${NC}"
echo -e "${BLUE}║   Coolify Deployment Instructions    ║${NC}"
echo -e "${BLUE}╚═══════════════════════════════════════╝${NC}"
echo ""
print_section "Next Steps:"
echo "1. Access Coolify Dashboard:"
echo "   URL: ${COOLIFY_URL}"
echo ""
echo "2. Create New Project:"
echo "   • Click 'New Project'"
echo "   • Enter name: ${PROJECT_NAME}"
echo ""
echo "3. Add Application:"
echo "   • Click 'Add Application'"
echo "   • Select 'Docker' build pack"
echo "   • Repository: ${GIT_REPO}"
echo "   • Branch: main"
echo ""
echo "4. Configure Environment:"
echo "   • Add environment variables from .env.production"
echo "   • Set DB_HOST to database service name"
echo ""
echo "5. Add Database Service:"
echo "   • Click 'Add Service' > 'Database'"
echo "   • Select MySQL 8.4"
echo "   • Configure with credentials in init.sql"
echo ""
echo "6. Configure Domain:"
echo "   • Add domain: vms.artsoftech.cloud"
echo "   • Enable SSL with Let's Encrypt"
echo ""
echo "7. Deploy:"
echo "   • Click 'Deploy' button"
echo "   • Monitor logs during deployment"
echo ""
echo "8. Verify:"
echo "   • Navigate to: https://vms.artsoftech.cloud"
echo "   • Login with admin/admin"
echo ""

echo -e "${GREEN}╔═══════════════════════════════════════╗${NC}"
echo -e "${GREEN}║   Deployment Ready for Coolify!     ║${NC}"
echo -e "${GREEN}╚═══════════════════════════════════════╝${NC}"
echo ""
