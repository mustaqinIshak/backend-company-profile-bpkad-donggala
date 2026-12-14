#!/bin/bash
set -e

# ============================================================
# BPKAD Production Docker Setup Script
# Armbian Server Configuration
# ============================================================

echo "🚀 BPKAD Production Docker Setup"
echo "================================"

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# ============================================================
# 1. Check Prerequisites
# ============================================================
echo -e "\n${YELLOW}[1/5]${NC} Checking prerequisites..."

if ! command -v docker &> /dev/null; then
    echo -e "${RED}❌ Docker not installed${NC}"
    exit 1
fi

if ! command -v docker-compose &> /dev/null && ! docker compose version &> /dev/null; then
    echo -e "${RED}❌ Docker Compose not installed${NC}"
    exit 1
fi

echo -e "${GREEN}✅ Docker found${NC}"
docker --version
docker compose version

# ============================================================
# 2. Configure Docker Daemon
# ============================================================
echo -e "\n${YELLOW}[2/5]${NC} Configuring Docker daemon..."

# Backup existing config
if [ -f /etc/docker/daemon.json ]; then
    sudo cp /etc/docker/daemon.json /etc/docker/daemon.json.backup
    echo -e "${GREEN}✅ Backed up existing daemon.json${NC}"
fi

# Copy new config
sudo cp docker-daemon-config.json /etc/docker/daemon.json
sudo chown root:root /etc/docker/daemon.json
sudo chmod 644 /etc/docker/daemon.json

echo -e "${GREEN}✅ Docker daemon configured${NC}"

# ============================================================
# 3. Configure Containerd
# ============================================================
echo -e "\n${YELLOW}[3/5]${NC} Configuring containerd..."

sudo mkdir -p /etc/containerd
sudo cp containerd-config.toml /etc/containerd/config.toml
sudo chown root:root /etc/containerd/config.toml
sudo chmod 644 /etc/containerd/config.toml

echo -e "${GREEN}✅ Containerd configured${NC}"

# ============================================================
# 4. Create SSD Directories
# ============================================================
echo -e "\n${YELLOW}[4/5]${NC} Creating SSD directories..."

sudo mkdir -p /mnt/ssd/docker
sudo mkdir -p /mnt/ssd/containerd
sudo chown -R root:root /mnt/ssd/docker
sudo chown -R root:root /mnt/ssd/containerd
sudo chmod 755 /mnt/ssd/docker
sudo chmod 755 /mnt/ssd/containerd

echo -e "${GREEN}✅ SSD directories created${NC}"

# ============================================================
# 5. Restart Docker & Containerd
# ============================================================
echo -e "\n${YELLOW}[5/5]${NC} Restarting Docker services..."

sudo systemctl stop docker.socket 2>/dev/null || true
sudo systemctl stop docker 2>/dev/null || true
sudo systemctl stop containerd 2>/dev/null || true
sleep 5

sudo systemctl daemon-reload
sudo systemctl start containerd
sleep 5
sudo systemctl start docker.socket
sudo systemctl start docker
sleep 10

echo -e "${GREEN}✅ Docker services restarted${NC}"

# ============================================================
# 6. Verify Configuration
# ============================================================
echo -e "\n${YELLOW}[Verify]${NC} Checking configuration..."

echo -e "\n📊 Disk Space:"
df -h | grep -E "^/dev|^Filesystem|ssd|mmcblk"

echo -e "\n🐳 Docker Info:"
docker info | grep -E "Docker Root Dir|Storage Driver"

echo -e "\n📦 Containerd:"
sudo ls -la /etc/containerd/config.toml

echo -e "\n${GREEN}✅ Setup complete!${NC}"
echo ""
echo "Next steps:"
echo "1. Remove old repo: rm -rf /opt/backend-bpkad-donggala /opt/bpkad-api"
echo "2. Clone fresh repo: git clone git@github.com:mustaqinIshak/backend-bpkad-donggala.git /opt/backend-bpkad-donggala"
echo "3. Deploy BPKAD #1: cd /opt/backend-bpkad-donggala/backend && docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build"
echo ""
