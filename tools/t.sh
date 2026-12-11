#!/bin/bash
# Tiny test helper (CSRF-aware). Usage: source tools/t.sh
B=${B:-http://127.0.0.1:8099}; JD=${JD:-/tmp/tj}; mkdir -p $JD
tok(){ curl -s -b $JD/$1 -c $JD/$1 "$B/${2:-login_customer.php}" | grep -o 'name="csrf-token" content="[^"]*' | head -1 | sed 's/.*content="//'; }
login(){ # login <jar> <email> <password> <page>
  local t; t=$(tok $1 $4); curl -s -b $JD/$1 -c $JD/$1 -o /dev/null -w "login $1 %{http_code} %{redirect_url}\n" --data-urlencode "csrf_token=$t" --data-urlencode "email=$2" --data-urlencode "password=$3" $B/$4; }
get(){ curl -s -b $JD/$1 -c $JD/$1 -o /tmp/out.html -w "GET $2 -> %{http_code}\n" "$B/$2"; if grep -qi "fatal error\|warning:\|notice:\|deprecated:\|stack trace" /tmp/out.html; then echo "   !! PHP problem on $2:"; grep -i -m3 "fatal error\|warning:\|notice:\|deprecated:" /tmp/out.html | sed 's/<[^>]*>//g'; fi; }
post(){ # post <jar> <path> <urlencoded data...>   (uses the page's own token via any page)
  local jar=$1 path=$2; shift 2; local t; t=$(tok $jar index.php); curl -s -b $JD/$jar -c $JD/$jar -o /tmp/out.html -w "POST $path -> %{http_code} %{redirect_url}\n" --data-urlencode "csrf_token=$t" "$@" "$B/$path"; }
sql(){ mysql -uroot -N gigmitra -e "$1"; }
