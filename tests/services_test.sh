#!/bin/bash
# Service cards and who may change a service.
source "$(dirname "${BASH_SOURCE[0]}")/config.sh"
D="$(dirname "$0")"
JAR="$D/svc.txt"; rm -f "$JAR"
PASS=0; FAIL=0

ok()  { printf "  \033[32mPASS\033[0m %-52s %s\n" "$1" "$2"; PASS=$((PASS+1)); }
bad() { printf "  \033[31mFAIL\033[0m %-52s got '%s' want '%s'\n" "$1" "$2" "$3"; FAIL=$((FAIL+1)); }
eq()  { if [ "$2" = "$3" ]; then ok "$1" "$2"; else bad "$1" "$2" "$3"; fi; }
q()   { $MYSQL -N -e "$1"; }
tok() { curl -s -b "$JAR" -c "$JAR" "$BASE$1" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }

$MYSQL -e "DELETE FROM activity_log WHERE action='login_failed';"
T=$(tok /login)
login_as "admin@shanfix.co.ke" "Shanfix@2026"

SID=$(q "SELECT id FROM services ORDER BY id LIMIT 1;")

echo ""
echo "=== 1. Services show as cards, with a list still available ==="
CARDS=$(curl -s -b "$JAR" "$BASE/services")
eq "cards by default"  "$(printf '%s' "$CARDS" | grep -c 'class=\"card service\"')" "$(q 'SELECT COUNT(*) FROM services;')"
eq "list on request"   "$(curl -s -b "$JAR" "$BASE/services?view=table" | grep -c 'class=\"card service\"')" "0"
eq "both views reachable" "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/services?view=table")" "200"

echo ""
echo "=== 2. A card never shows a document as a broken picture ==="
eq "no PDF inside an img tag" "$(printf '%s' "$CARDS" | grep -c 'img src=\"/files/[^\"]*\.pdf\"')" "0"

echo ""
echo "=== 3. The service page no longer offers past print jobs ==="
SHOW=$(curl -s -b "$JAR" "$BASE/services/$SID")
eq "the page opens"         "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$BASE/services/$SID")" "200"
eq "no past-work panel"     "$(printf '%s' "$SHOW" | grep -c 'Work we have done')" "0"
eq "no job links on it"     "$(printf '%s' "$SHOW" | grep -c 'href="/jobs/')" "0"
T=$(tok "/services/$SID")
eq "linking a job is gone"  "$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/services/$SID/examples" \
   --data "_token=$T&job_id=1")" "404"

echo ""
echo "=== 4. Only people who manage services can change one ==="
HASH=$(php -r 'echo password_hash("Role@2026", PASSWORD_DEFAULT);')
$MYSQL -e "DELETE FROM users WHERE email='svcstaff@shanfix.co.ke';
  INSERT INTO users (name,email,password_hash,role,is_active) VALUES ('Svc Staff','svcstaff@shanfix.co.ke','$HASH','staff',1);
  INSERT INTO user_roles (user_id,role) SELECT id,'staff' FROM users WHERE email='svcstaff@shanfix.co.ke';"
SJAR="$D/svcstaff.txt"; rm -f "$SJAR"
curl -s -c "$SJAR" "$BASE/login" > /dev/null
JAR=$SJAR login_as "svcstaff@shanfix.co.ke" "Role@2026"
eq "staff can see the service"   "$(curl -s -o /dev/null -w '%{http_code}' -b "$SJAR" "$BASE/services/$SID")" "200"
eq "but not edit it"             "$(curl -s -o /dev/null -w '%{http_code}' -b "$SJAR" "$BASE/services/$SID/edit")" "403"

$MYSQL -e "DELETE FROM users WHERE email='svcstaff@shanfix.co.ke';"
rm -f "$JAR" "$SJAR"

echo ""
echo "==================================================="
printf "  \033[32mPASSED: %d\033[0m   \033[31mFAILED: %d\033[0m\n" "$PASS" "$FAIL"
echo "==================================================="
exit $FAIL
