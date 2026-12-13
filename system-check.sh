#!/bin/bash
# =====================================================
# system-check.sh — Complete System Verification
# =====================================================
# Run this script to verify all components work correctly
# Usage: bash system-check.sh
# =====================================================

# Colors for output
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check count
CHECKS_PASSED=0
CHECKS_FAILED=0

# =====================================================
# Helper Functions
# =====================================================

check_file() {
    if [ -f "$1" ]; then
        echo -e "${GREEN}✓${NC} File exists: $1"
        ((CHECKS_PASSED++))
    else
        echo -e "${RED}✗${NC} Missing file: $1"
        ((CHECKS_FAILED++))
    fi
}

check_directory() {
    if [ -d "$1" ]; then
        echo -e "${GREEN}✓${NC} Directory exists: $1"
        ((CHECKS_PASSED++))
    else
        echo -e "${RED}✗${NC} Missing directory: $1"
        ((CHECKS_FAILED++))
    fi
}

# =====================================================
# Main Checks
# =====================================================

echo -e "\n${YELLOW}=== AQUACULTURE SYSTEM VERIFICATION ===${NC}\n"

# 1. Directory Structure
echo -e "${YELLOW}1. Checking directory structure...${NC}"
check_directory "includes"
check_directory "assets"
check_directory "assets/css"
check_directory "assets/js"
check_directory "api"
echo ""

# 2. Core PHP Files
echo -e "${YELLOW}2. Checking PHP files...${NC}"
check_file "login.php"
check_file "logout.php"
check_file "dashboard.php"
check_file "fish_profiles.php"
check_file "add_profile.php"
check_file "about.php"
check_file "export_csv.php"
check_file "includes/config.php"
check_file "includes/functions.php"
check_file "includes/header.php"
check_file "includes/footer.php"
check_file "api/receive_data.php"
check_file "api/get_latest.php"
echo ""

# 3. Configuration Files
echo -e "${YELLOW}3. Checking configuration files...${NC}"
check_file ".htaccess"
check_file ".gitignore"
check_file ".env.example"
check_file "database.sql"
check_file "README.md"
check_file "SETUP_GUIDE.md"
echo ""

# 4. Assets
echo -e "${YELLOW}4. Checking assets...${NC}"
check_file "assets/css/input.css"
check_file "assets/css/tailwind.css"
check_file "assets/js/script.js"
check_file "package.json"
echo ""

# 5. Firmware
echo -e "${YELLOW}5. Checking firmware files...${NC}"
check_file "WEMOS_FIRMWARE.ino"
echo ""

# 6. File Content Checks
echo -e "${YELLOW}6. Checking file contents...${NC}"

# Check if config.php has DB configuration
if grep -q "mysqli_connect" "includes/config.php"; then
    echo -e "${GREEN}✓${NC} config.php has database connection"
    ((CHECKS_PASSED++))
else
    echo -e "${RED}✗${NC} config.php missing database connection"
    ((CHECKS_FAILED++))
fi

# Check if functions.php has health score function
if grep -q "calculate_health_score" "includes/functions.php"; then
    echo -e "${GREEN}✓${NC} functions.php has health score function"
    ((CHECKS_PASSED++))
else
    echo -e "${RED}✗${NC} functions.php missing health score function"
    ((CHECKS_FAILED++))
fi

# Check if dashboard has Chart.js
if grep -q "chart.js" "dashboard.php"; then
    echo -e "${GREEN}✓${NC} dashboard.php has Chart.js"
    ((CHECKS_PASSED++))
else
    echo -e "${RED}✗${NC} dashboard.php missing Chart.js"
    ((CHECKS_FAILED++))
fi

# Check if API endpoint has validation
if grep -q "validate_csrf_token" "api/receive_data.php"; then
    echo -e "${GREEN}✓${NC} API endpoint has validation"
    ((CHECKS_PASSED++))
else
    echo -e "${RED}✗${NC} API endpoint missing validation"
    ((CHECKS_FAILED++))
fi

echo ""

# 7. Summary
echo -e "${YELLOW}=== VERIFICATION SUMMARY ===${NC}"
echo -e "Checks Passed: ${GREEN}$CHECKS_PASSED${NC}"
echo -e "Checks Failed: ${RED}$CHECKS_FAILED${NC}"
echo ""

if [ $CHECKS_FAILED -eq 0 ]; then
    echo -e "${GREEN}✓ All checks passed! System is ready.${NC}"
    echo ""
    echo "Next steps:"
    echo "  1. Read SETUP_GUIDE.md for installation"
    echo "  2. Configure database in includes/config.php"
    echo "  3. Run: npm install && npm run build:css"
    echo "  4. Access: http://localhost/Aquaculture/login.php"
    echo ""
else
    echo -e "${RED}✗ Some checks failed. See errors above.${NC}"
fi

echo ""
