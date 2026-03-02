#!/bin/bash

# FTP Upload Script for Voting System
# Use this if you don't have SSH/rsync access

# Configuration - UPDATE THESE VALUES
FTP_HOST="vms.artsoftech.cloud"
FTP_USER="your_ftp_username"
FTP_PASS="your_ftp_password"
FTP_PORT="21"
REMOTE_PATH="/public_html/voting"

echo "=== Voting System FTP Uploader ==="
echo "Uploading to: ${FTP_HOST}${REMOTE_PATH}"
echo ""

# Create FTP batch file
cat > /tmp/ftp_commands.txt <<EOF
open ${FTP_HOST} ${FTP_PORT}
${FTP_USER}
${FTP_PASS}
cd ${REMOTE_PATH}
lcd $(pwd)
mput *.php
mput *.css
mput *.md
mput .htaccess
mkdir images
cd images
lcd images
mput *
cd ..
lcd ..
quit
EOF

# Upload via FTP
ftp -i -s:/tmp/ftp_commands.txt

# Clean up
rm /tmp/ftp_commands.txt

echo ""
echo "Upload complete!"
echo "Don't forget to:"
echo "1. Upload .env file separately (for security)"
echo "2. Set correct file permissions"
echo "3. Test the application at http://${FTP_HOST}/voting"
