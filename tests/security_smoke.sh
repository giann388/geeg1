#!/bin/bash
# Security smoke test. Jalankan dari Git Bash/WSL di root project saat container hidup (docker compose up -d):
#   bash tests/security_smoke.sh
# Data yang diubah test (komentar XSS, login_attempts, rate_limits) dibersihkan di akhir.
set -a; . "$(dirname "$0")/../.env"; set +a
B=${BASE_URL:-http://localhost:8080}
sql() { docker compose exec -T -e MYSQL_PWD="$DB_PASS" db mysql -u"$DB_USER" "$@"; }
T=$(mktemp -d); command -v cygpath >/dev/null && T=$(cygpath -m "$T")
pass() { echo "PASS  $1"; }
fail() { echo "FAIL  $1"; }
check() { if [ "$2" = "$3" ]; then pass "$1 ($2)"; else fail "$1 (got $2, want $3)"; fi; }

token() { # $1 jar, $2 path
  curl -s -b "$T/$1" -c "$T/$1" "$B$2" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'
}
login() { # $1 jar, $2 user, $3 pass
  local tk; tk=$(token "$1" /login.php)
  curl -s -o /dev/null -w '%{http_code}' -b "$T/$1" -c "$T/$1" --data-urlencode "csrf_token=$tk" \
    --data-urlencode "username=$2" --data-urlencode "password=$3" "$B/login.php"
}
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
sid() { grep acecast_sid "$T/$1" | awk '{print $7}'; }

for p in / /news.php /matches.php /tournaments.php /tournament.php?id=1 /article.php?id=1 /login.php /register.php; do
  check "GET $p" "$(code $B$p)" 200
done

echo "--- Session"
token m /login.php > /dev/null; before=$(sid m)
check "login member" "$(login m marcel "$MEMBER_PASSWORD")" 302
after=$(sid m)
[ -n "$before" ] && [ "$before" != "$after" ] && pass "session ID regenerated after login" || fail "session ID not regenerated"
curl -sI $B/login.php | grep -i 'set-cookie' | grep -qi 'httponly' && grep -qi 'samesite=lax' <(curl -sI $B/login.php) && pass "cookie HttpOnly + SameSite=Lax" || fail "cookie flags"
curl -s -b "acecast_sid=attackerfixedid123" -c "$T/fx" -o /dev/null $B/login.php
[ "$(sid fx)" != "attackerfixedid123" ] && pass "strict mode: attacker-chosen session ID rejected" || fail "session fixation"

echo "--- CSRF / method"
check "POST comment without token" "$(code -b $T/m -d 'news_id=1&body=hi' $B/comment_add.php)" 403
check "POST comment wrong token" "$(code -b $T/m -d 'csrf_token=deadbeef&news_id=1&body=hi' $B/comment_add.php)" 403
check "GET logout" "$(code -b $T/m $B/logout.php)" 405

echo "--- Function-level authz (member)"
for p in /manage/ /manage/news.php /manage/news_edit.php /manage/teams.php /admin/users.php /admin/comments.php; do
  check "member GET $p" "$(code -b $T/m $B$p)" 403
done
check "guest GET /admin/users.php -> redirect login" "$(code $B/admin/users.php)" 302

echo "--- XSS"
tk=$(token m /article.php?id=1)
curl -s -o /dev/null -b $T/m --data-urlencode "csrf_token=$tk" -d news_id=1 --data-urlencode 'body=<script>alert(1)</script><img src=x onerror=alert(2)>' $B/comment_add.php
page=$(curl -s -b $T/m "$B/article.php?id=1")
echo "$page" | grep -q '&lt;script&gt;alert(1)&lt;/script&gt;' && ! echo "$page" | grep -q '<script>alert' && pass "stored XSS payload rendered as text" || fail "XSS"
curl -sI $B/ | grep -qi "script-src 'none'" && pass "CSP script-src 'none' header" || fail "CSP"
check "comment cooldown (2nd comment within 15s -> redirect + flash)" "$(code -b $T/m --data-urlencode "csrf_token=$tk" -d news_id=1 -d body=again $B/comment_add.php)" 302
curl -s -b $T/m $B/ | grep -q 'Please wait a moment' && pass "cooldown message shown" || fail "cooldown"

echo "--- Mass assignment"
tk=$(token m /account.php)
curl -s -o /dev/null -b $T/m --data-urlencode "csrf_token=$tk" -d 'action=profile&display_name=Marcel&email=marcel@acecast.test&role=admin&username=hacker&is_active=1' $B/account.php
r=$(sql -N -e "SELECT CONCAT(username,':',role) FROM esports_secprog.users WHERE email='marcel@acecast.test'")
check "role=admin in profile form ignored" "$r" "marcel:member"

echo "--- Password change ends other sessions"
check "login member (2nd session)" "$(login m2 marcel "$MEMBER_PASSWORD")" 302
tk=$(token m /account.php)
curl -s -o /dev/null -b $T/m -c $T/m --data-urlencode "csrf_token=$tk" -d action=password --data-urlencode "current_password=$MEMBER_PASSWORD" \
  -d new_password=Temp-Pass-123 -d new_password_confirm=Temp-Pass-123 $B/account.php
check "other session logged out after password change" "$(code -b $T/m2 $B/account.php)" 302
check "session that changed the password stays logged in" "$(code -b $T/m -c $T/m $B/account.php)" 200
tk=$(token m /account.php)
curl -s -o /dev/null -b $T/m -c $T/m --data-urlencode "csrf_token=$tk" -d action=password -d current_password=Temp-Pass-123 \
  --data-urlencode "new_password=$MEMBER_PASSWORD" --data-urlencode "new_password_confirm=$MEMBER_PASSWORD" $B/account.php
check "password restored, still logged in" "$(code -b $T/m -c $T/m $B/account.php)" 200

echo "--- Email change rate limit"
tk=$(token m /account.php)
for i in 1 2 3 4 5; do
  curl -s -o /dev/null -b $T/m -c $T/m --data-urlencode "csrf_token=$tk" -d action=profile -d display_name=Marcel     -d email=dafi@acecast.test $B/account.php
done
msg=$(curl -s -b $T/m -c $T/m --data-urlencode "csrf_token=$tk" -d action=profile -d display_name=Marcel -d email=dafi@acecast.test $B/account.php)
echo "$msg" | grep -q 'Terlalu banyak percobaan ganti email' && ! echo "$msg" | grep -q 'sudah dipakai'   && pass "email change blocked after 5 tries, no email info leaked" || fail "email change rate limit"
check "marcel's email unchanged" "$(sql -N -e "SELECT email FROM esports_secprog.users WHERE username='marcel'")" "marcel@acecast.test"

echo "--- SQL injection"
check "search payload' OR 1=1 -- " "$(curl -s "$B/news.php?q=%27%20OR%201%3D1%20--%20" | grep -c 'class="news-card"')" 0
check "sort=injection falls back to whitelist" "$(code "$B/news.php?sort=n.id;DROP%20TABLE%20users")" 200
check "id=1 OR 1=1" "$(code "$B/article.php?id=1%20OR%201=1")" 404

echo "--- IDOR / ownership"
# dafi (editor) memiliki berita 1-3 (3 = draft) dan turnamen 1 & 3. Berita 4-5 dan turnamen 2 milik ghian (admin).
check "login editor dafi" "$(login b dafi "$EDITOR_PASSWORD")" 302
check "dafi edit ghian's news (id 4)" "$(code -b $T/b "$B/manage/news_edit.php?id=4")" 403
tk=$(token b /manage/news.php)
check "dafi delete ghian's news via POST" "$(code -b $T/b --data-urlencode "csrf_token=$tk" -d 'action=delete&id=4' $B/manage/news.php)" 403
check "dafi edit own news (id 1)" "$(code -b $T/b "$B/manage/news_edit.php?id=1")" 200
check "dafi view own draft (id 3)" "$(code -b $T/b "$B/article.php?id=3")" 200
check "member view dafi's draft (id 3)" "$(code -b $T/m "$B/article.php?id=3")" 404
check "guest view draft (id 3)" "$(code "$B/article.php?id=3")" 404
check "dafi manage ghian's tournament (id 2)" "$(code -b $T/b "$B/manage/tournament_edit.php?id=2")" 403
check "dafi add match to ghian's tournament" "$(code -b $T/b "$B/manage/match_edit.php?tournament_id=2")" 403
check "dafi delete team (admin only)" "$(code -b $T/b --data-urlencode "csrf_token=$tk" -d 'action=delete&id=1' $B/manage/teams.php)" 403
cid=$(sql -N -e "SELECT id FROM esports_secprog.comments WHERE news_id=4 LIMIT 1")
check "dafi delete marcel's comment on ghian's news" "$(code -b $T/b --data-urlencode "csrf_token=$tk" -d "comment_id=$cid" $B/comment_delete.php)" 403

echo "--- Upload"
# Kode PHP biasa yang disamarkan sebagai .jpg. (Payload web shell sungguhan diblokir antivirus Windows saat dibaca curl.)
printf '<?php echo "pwned"; ?>' > "$T/shell.jpg"
tk=$(token b /manage/news_edit.php?id=1)
out=$(curl -s -b $T/b -F "csrf_token=$tk" -F 'title=Upload test' -F 'body=Isi berita minimal dua puluh karakter.' -F status=published -F "image=@$T/shell.jpg;type=image/jpeg" "$B/manage/news_edit.php?id=1")
echo "$out" | grep -q 'File harus berupa gambar' && pass "shell.php renamed .jpg rejected" || fail "upload shell"
printf '\211PNG\r\n\032\nAAAAAAAAAA' > "$T/fake.png"
out=$(curl -s -b $T/b -F "csrf_token=$tk" -F 'title=Upload test' -F 'body=Isi berita minimal dua puluh karakter.' -F status=published -F "image=@$T/fake.png;type=image/png" "$B/manage/news_edit.php?id=1")
echo "$out" | grep -qE 'rusak|harus berupa gambar' && pass "fake PNG (header only) rejected" || fail "fake png"
check "image.php path traversal" "$(code "$B/image.php?f=../config/config.php")" 404
check "direct access to src/" "$(code "$B/src/auth.php")" 404

echo "--- Admin"
check "login admin ghian" "$(login a ghian "$ADMIN_PASSWORD")" 302
check "admin GET /admin/users.php" "$(code -b $T/a $B/admin/users.php)" 200
check "admin edit dafi's news" "$(code -b $T/a "$B/manage/news_edit.php?id=1")" 200
tk=$(token a /admin/users.php)
check "admin demote self" "$(code -b $T/a --data-urlencode "csrf_token=$tk" -d 'action=role&user_id=1&role=member' $B/admin/users.php)" 302
check "admin still admin" "$(sql -N -e 'SELECT role FROM esports_secprog.users WHERE id=1')" admin
check "invalid role value" "$(code -b $T/a --data-urlencode "csrf_token=$tk" -d 'action=role&user_id=3&role=superadmin' $B/admin/users.php)" 400
curl -s -o /dev/null -b $T/a --data-urlencode "csrf_token=$tk" -d 'action=toggle_active&user_id=3' $B/admin/users.php
check "deactivated member's session killed" "$(code -b $T/m $B/account.php)" 302
curl -s -o /dev/null -b $T/a --data-urlencode "csrf_token=$tk" -d 'action=toggle_active&user_id=3' $B/admin/users.php

echo "--- Brute force"
for i in 1 2 3 4 5; do login x marcel "wrong-password-$i" > /dev/null; done
curl -s -b $T/x $B/login.php > /dev/null
tk=$(token x /login.php)
msg=$(curl -s -b $T/x -c $T/x --data-urlencode "csrf_token=$tk" -d username=marcel --data-urlencode "password=$MEMBER_PASSWORD" $B/login.php)
echo "$msg" | grep -q 'Terlalu banyak percobaan' && pass "locked after 5 fails (even with correct password)" || fail "lockout"
tk=$(token y /login.php)
msg=$(curl -s -b $T/y -c $T/y --data-urlencode "csrf_token=$tk" -d username=nosuchuser -d password=whatever123 $B/login.php)
echo "$msg" | grep -q 'Username atau password salah' && pass "generic error for unknown user" || fail "generic error"
sql -N -e "SELECT LEFT(password_hash,4) FROM esports_secprog.users LIMIT 1" | grep -q '^\$2y\$' && pass "passwords stored as bcrypt" || fail "hash"

echo "--- Register rate limit"
sql -e "DELETE FROM esports_secprog.rate_limits WHERE action='register'"
tk=$(token r /register.php)
for i in 1 2 3 4 5 6 7 8 9 10; do
  curl -s -o /dev/null -b $T/r -c $T/r --data-urlencode "csrf_token=$tk" -d username=ghian -d display_name=x \
    -d email=probe$i@example.test -d password=Password123 -d password_confirm=Password123 $B/register.php
done
msg=$(curl -s -b $T/r -c $T/r --data-urlencode "csrf_token=$tk" -d username=ghian -d display_name=x \
  -d email=probe11@example.test -d password=Password123 -d password_confirm=Password123 $B/register.php)
echo "$msg" | grep -q 'Terlalu banyak percobaan pendaftaran' && ! echo "$msg" | grep -q 'sudah terdaftar' \
  && pass "register blocked after 10 tries, no username info leaked" || fail "register rate limit"

echo "--- Cleanup"
sql -e "DELETE FROM esports_secprog.login_attempts; DELETE FROM esports_secprog.rate_limits; DELETE FROM esports_secprog.comments WHERE body LIKE '%alert%'"
rm -rf "$T"
