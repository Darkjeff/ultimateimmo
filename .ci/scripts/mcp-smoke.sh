# Copyright (C) 2026 MDW <mdeweerd@users.noreply.github.com>
#
# This program is free software; you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation; either version 3 of the License, or
# (at your option) any later version.
#
# This program is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with this program. If not, see <https://www.gnu.org/licenses/>.
# Proves the activation of the integrated MCP server of the core ai
# module with the minimum number of calls: a probe without the key
# (the server exists and is gated), one initialize with the key (the
# protocol answers and the server identifies itself) and one
# tools/list with the key (the tool pipeline of the handler works and
# the module registered its tools). The full round trip of the tools
# stays in api-smoke.sh; this gate runs right after the activation,
# so a broken activation fails here with its own message instead of
# surfacing as unrelated MCP failures later.
#
# The gates of mcp_server.php, verified in the 24.0.4 sources, make
# the three answers name the broken constant on their own: the server
# answers 503 "MCP Server Disabled" when the ai module is disabled or
# AI_MCP_ENABLED is unset, 503 "MCP Server Misconfigured:
# AI_MCP_USER_ID not set" when the service user constant is missing,
# 500 "MCP Service User not found" when that user does not exist, and
# 401 "Unauthorized" when the key does not match AI_MCP_API_KEY. A
# release without the ai module (20.0.x) answers 404 on the endpoint:
# nothing to smoke, the script reports the skip and passes.
set -uo pipefail

htdocs="${DOLIBARR_HTDOCS:?DOLIBARR_HTDOCS must point at the htdocs directory}"
port="${MCP_SMOKE_PORT:-8081}"
log="${MCP_SMOKE_LOG:-mcp-server.log}"
mcpurl="http://127.0.0.1:${port}/ai/server/mcp_server.php"
# The key activate-module.php seeds on the releases carrying the ai
# module; it is no secret, it gates a throwaway CI instance only.
mcpkey="${AI_MCP_API_KEY:-ci-ultimateimmo-mcp-key}"
failed=0
tmp=$(mktemp -d)

# Through the same router as the page smoke: the built-in server
# serves from the directory it was started in, while the pages
# include main.inc.php through paths relative to their own
# directory.
router="$(cd "$(dirname "$0")" && pwd)/smoke-router.php"
php -S "127.0.0.1:${port}" -t "${htdocs}" "${router}" > "${log}" 2>&1 &
server=$!
trap 'kill "${server}" 2>/dev/null || true; rm -rf "${tmp}"' EXIT
for _ in $(seq 1 30); do
	if curl -fsS -o /dev/null "http://127.0.0.1:${port}/index.php"; then
		break
	fi
	sleep 1
done

# jsonv <file> <python expression over the decoded answer d>
jsonv() {
	python3 -c 'import json,sys
try:
	d = json.load(open(sys.argv[1]))
except Exception:
	print("")
	sys.exit(0)
try:
	v = eval(sys.argv[2], {"d": d})
except Exception:
	print("")
	sys.exit(0)
if v is None:
	print("")
else:
	print(v)' "$1" "$2"
}

# call <file> <what> <key> <json request>: one MCP call, its HTTP
# code lands in callcode. The answer rides on the ERROR line of a
# failed call, cut to the annotation width: the error bodies of the
# server name the broken activation constant.
callcode=''
call() {
	local file="$1" what="$2" key="$3" body="$4" logpos
	local -a headers
	headers=(-H 'Content-Type: application/json')
	if [ -n "${key}" ]; then
		headers+=(-H "X-API-Key: ${key}")
	fi
	logpos=0
	if [ -f "${log}" ]; then
		logpos=$(wc -c < "${log}")
	fi
	callcode=$(curl -sS -o "${file}" -w '%{http_code}' -X POST "${headers[@]}" --data "${body}" "${mcpurl}")
	if [ "${callcode}" = "000" ]; then
		echo "ERROR: ${what}: the server did not answer (code 000), the server log head follows"
		head -5 "${log}" 2>/dev/null | cut -c1-300 | while IFS= read -r line; do
			echo "ERROR: mcp server log: ${line}"
		done
		failed=1
		return
	fi
	if grep -qiE '(Fatal error|Parse error|Uncaught [A-Za-z]*(Error|Exception)|(Warning|Deprecated|Notice):)' "${file}" 2>/dev/null; then
		echo "ERROR: ${what} answered ${callcode} with a PHP error in the body :: $(head -c 280 "${file}" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
		failed=1
		tail -c +"$((logpos + 1))" "${log}" 2>/dev/null | grep -aiE 'PHP (Fatal|Parse|Warning|Deprecated|Notice)|Uncaught|Stack trace|^#[0-9]|thrown in' | head -10 | cut -c1-320 | while IFS= read -r line; do
			echo "ERROR: server log of ${what}: ${line}"
		done
		return
	fi
}

# Call 1 of 3: the probe without the key decides whether the release
# carries the server at all. A 404 is the release without the ai
# module: skip, nothing was activated there. The 503 and 500 bodies
# of a half-activated server name the broken constant themselves.
call "${tmp}/probe.json" "the mcp server probe" "" '{"jsonrpc":"2.0","id":0,"method":"ping","params":{}}'
if [ "${callcode}" = "404" ]; then
	echo "  mcp activation smoke: no ai module on this release, skipped (1 call)"
	exit 0
fi
if [ "${callcode}" != "401" ]; then
	echo "ERROR: the mcp server probe answered ${callcode}, expected 401 without the key (or 404 without the ai module) :: $(head -c 280 "${tmp}/probe.json" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
	failed=1
fi

# Call 2 of 3: initialize with the key. A 401 here means the key does
# not match AI_MCP_API_KEY; the server name proves the protocol layer
# answered, not a stray page.
call "${tmp}/init.json" "mcp initialize" "${mcpkey}" '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"ci-mcp-smoke","version":"1"}}}'
if [ "${callcode}" != "200" ]; then
	echo "ERROR: mcp initialize answered ${callcode}, expected 200 :: $(head -c 280 "${tmp}/init.json" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
	failed=1
else
	name=$(jsonv "${tmp}/init.json" 'd["result"]["serverInfo"]["name"]')
	if [ "${name}" != "Dolibarr MCP Server" ]; then
		echo "ERROR: the mcp server name is '${name}', expected 'Dolibarr MCP Server' :: $(head -c 280 "${tmp}/init.json" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
		failed=1
	fi
fi

# Call 3 of 3: tools/list with the key. A server may answer its
# protocol with no tool at all, so the count and the module
# registration are both asserted: the tools of the module prove the
# aimcp hook ran and the service user the server promoted is the one
# the activation granted the rights to.
call "${tmp}/tools.json" "mcp tools/list" "${mcpkey}" '{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}'
if [ "${callcode}" != "200" ]; then
	echo "ERROR: mcp tools/list answered ${callcode}, expected 200 :: $(head -c 280 "${tmp}/tools.json" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
	failed=1
else
	count=$(jsonv "${tmp}/tools.json" 'len(d["result"]["tools"])')
	if ! printf '%s' "${count}" | grep -qE '^[1-9][0-9]*$'; then
		echo "ERROR: the mcp server lists '${count}' tools, expected at least one :: $(head -c 280 "${tmp}/tools.json" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
		failed=1
	fi
	moduletools=$(jsonv "${tmp}/tools.json" 'sum(1 for x in d["result"]["tools"] if x["name"].startswith("ultimateimmo_"))')
	if ! printf '%s' "${moduletools}" | grep -qE '^[1-9][0-9]*$'; then
		echo "ERROR: the mcp server lists no ultimateimmo tool, expected the tools of the module hook :: $(head -c 280 "${tmp}/tools.json" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
		failed=1
	fi
fi

if [ "${failed}" -eq 0 ]; then
	echo "  mcp activation smoke: 3 calls, the server is properly activated"
	exit 0
fi
echo "  mcp activation smoke: 3 calls, the activation gate failed"
exit 1
