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
# Exercises the REST routes of the module against the CI instance
# served by smoke-pages.sh, the way an api client does: no module
# page is involved. The core status answer proves the api serves at
# all; the authorizations answer of the admin key proves the
# rights map; one full create/get/put/delete round trip walks the
# rental chain (owner, property type, property, renter, rent,
# receipt); the three phase 2 workflow routes run their own round
# trip (generate from the rent, validate, payment into a bank account
# of the core banque module through the CRUD payment route); the
# read-only key must read the lists and be refused every write. The
# api keys are the ones .ci/scripts/activate-module
# .php seeds. On a release carrying the ai module (Dolibarr 24 and
# newer), the integrated MCP server answers the same registration
# through the aimcp hook: initialize, tools/list, one tools/call
# round trip and the 401 of a keyless request, skipped on a release
# answering 404 on the endpoint. A wrong status code, a PHP error
# inside an answer or a wrong JSON value fails the run.
set -uo pipefail

port="${SMOKE_PORT:-8080}"
base="http://127.0.0.1:${port}"
adminkey='ci-ultimateimmo-admin-key'
readonlykey='ci-ultimateimmo-readonly-key'
# The log of the built-in server the page smoke started, the same
# default it uses: the api requests run against that server, so the
# window of this log taken around a failed request holds the PHP
# fatal an empty 500 answer hides.
serverlog="${SMOKE_LOG:-php-server.log}"
tmp=$(mktemp -d)
trap 'rm -rf "${tmp}"' EXIT
failed=0

# api <file> <what> <expected code> <key> [curl arguments...] <url>
# The url is the last argument, and every argument after the key is
# passed to curl untouched, so query strings stay one word.
api() {
	local file="$1" what="$2" want="$3" key="$4" code logpos
	shift 4
	if [ -n "${key}" ]; then
		set -- -H "DOLAPIKEY: ${key}" "$@"
	fi
	logpos=0
	if [ -f "${serverlog}" ]; then
		logpos=$(wc -c < "${serverlog}")
	fi
	code=$(curl -sS -o "${file}" -w '%{http_code}' "$@")
	if [ "${code}" != "${want}" ]; then
		# The first bytes of the answer ride on the ERROR line itself:
		# the page smoke surfaces only the ERROR lines of this log as
		# annotations, so a restler error body printed on its own line
		# would never reach the annotation list.
		body=$(head -c 280 "${file}" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')
		echo "ERROR: ${what} answered ${code}, expected ${want} :: ${body}"
		# An empty answer with a 500 is a PHP fatal, and the fatal
		# lives in the server log, whose final scan of the page smoke
		# only reads the lines carrying a module path. The window of
		# the log written since the request carries the fatal whatever
		# file raised it.
		if [ -f "${serverlog}" ]; then
			tail -c +"$((logpos + 1))" "${serverlog}" | grep -aiE 'PHP (Fatal|Parse|Warning|Deprecated|Notice)|Uncaught|Stack trace|^#[0-9]|thrown in' | head -10 | cut -c1-320 | while IFS= read -r line; do
				echo "ERROR: server log of ${what}: ${line}"
			done
		fi
		failed=1
		return 1
	fi
	if grep -qiE '(Fatal error|Parse error|Uncaught [A-Za-z]*(Error|Exception)|(Warning|Deprecated|Notice):)' "${file}"; then
		echo "ERROR: ${what} holds a PHP error or warning"
		failed=1
		return 1
	fi
	return 0
}

# jsonv <file> <python expression over the decoded answer d>
# For a tools/call answer of the MCP server, the decoded payload of
# the first text content block is bound as t as well.
jsonv() {
	python3 -c 'import json,sys
try:
	d = json.load(open(sys.argv[1]))
except Exception:
	print("")
	sys.exit(0)
t = None
try:
	c = d["result"]["content"]
	if isinstance(c, list) and c and isinstance(c[0], dict) and "text" in c[0]:
		t = json.loads(c[0]["text"])
except Exception:
	t = None
try:
	v = eval(sys.argv[2], {"d": d, "t": t})
except Exception:
	print("")
	sys.exit(0)
if v is None:
	print("")
else:
	print(v)' "$1" "$2"
}

# expect <what> <actual> <wanted>
expect() {
	if [ "$2" != "$3" ]; then
		echo "ERROR: $1 is '$2', expected '$3'"
		failed=1
	fi
}

# expectid <what> <value>: an api answer must carry a real id.
expectid() {
	if ! printf '%s' "$2" | grep -qE '^[1-9][0-9]*$'; then
		echo "ERROR: $1 returned '$2', expected the id of the new record"
		failed=1
	fi
}

apibase="${base}/api/index.php"

# The core status: 200 with the admin key, 401 with no key at all.
api "${tmp}/status.json" "GET status with the admin key" 200 "${adminkey}" "${apibase}/status" || true
expect "status answer code" "$(jsonv "${tmp}/status.json" 'd["success"]["code"]')" "200"
expect "status carries the dolibarr version" "$(jsonv "${tmp}/status.json" 'len(str(d["success"].get("dolibarr_version", ""))) > 0')" "True"
api "${tmp}/status401.json" "GET status with no key" 401 "" "${apibase}/status" || true

# The authorizations answer of the admin key: the routes map of the
# dispatcher decides what it answers.
api "${tmp}/auth.json" "GET authorizations with the admin key" 200 "${adminkey}" "${apibase}/ultimateimmo/authorizations" || true
expect "authorizations module" "$(jsonv "${tmp}/auth.json" 'd["module"]')" "ultimateimmo"
expect "authorizations user is the admin" "$(jsonv "${tmp}/auth.json" 'd["user"]["admin"]')" "True"
expect "authorizations allow immoowners GET" "$(jsonv "${tmp}/auth.json" '[r["GET"] for r in d["routes"] if r["route"] == "immoowners"][0]')" "True"
expect "authorizations allow immoowners POST" "$(jsonv "${tmp}/auth.json" '[r["POST"] for r in d["routes"] if r["route"] == "immoowners"][0]')" "True"
expect "authorizations refuse immopropertytypes POST" "$(jsonv "${tmp}/auth.json" '[r["POST"] for r in d["routes"] if r["route"] == "immopropertytypes"][0]')" "False"
api "${tmp}/auth401.json" "GET authorizations with no key" 401 "" "${apibase}/ultimateimmo/authorizations" || true

# One create/get/put/delete round trip through the rental chain,
# with the same fields the functional rental test writes through the
# cards (unix timestamps for the date fields, the convention
# createCommon reads). The property type comes from the dictionary
# data the module ships, the way a user picks it in the form.
now=$(date +%s)
yearlater=$((now + 31536000))

api "${tmp}/owner.json" "POST immoowners" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data '{"ref":"CISMAPI-OWNER","civility_id":3,"firstname":"Marie","lastname":"Cismoke","email":"cismoke-owner@example.com","address":"1 rue de la Gare","zip":"75001","town":"Paris","phone":"0102030405","status":1}' \
	"${apibase}/ultimateimmo/immoowners" || true
ownerid=$(jsonv "${tmp}/owner.json" 'd')
expectid "POST immoowners" "${ownerid}"

api "${tmp}/ptypes.json" "GET immopropertytypes" 200 "${adminkey}" "${apibase}/ultimateimmo/immopropertytypes" || true
ptypeid=$(jsonv "${tmp}/ptypes.json" 'd[0]["id"] if d else ""')
expectid "GET immopropertytypes (the module must ship its property types)" "${ptypeid}"

api "${tmp}/property.json" "POST immoproperties" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"ref\":\"CISMAPI-PROPERTY\",\"property_type_id\":${ptypeid},\"label\":\"Ci Smoke Property\",\"fk_owner\":${ownerid},\"address\":\"1 rue de la Gare\",\"zip\":\"75001\",\"town\":\"Paris\",\"area\":60,\"numroom\":3,\"status\":1}" \
	"${apibase}/ultimateimmo/immoproperties" || true
propertyid=$(jsonv "${tmp}/property.json" 'd')
expectid "POST immoproperties" "${propertyid}"

api "${tmp}/renter.json" "POST immorenters" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data '{"ref":"CISMAPI-RENTER","civility_id":3,"firstname":"Paul","lastname":"Cismoke","email":"cismoke-renter@example.com","birth":631152000,"status":1}' \
	"${apibase}/ultimateimmo/immorenters" || true
renterid=$(jsonv "${tmp}/renter.json" 'd')
expectid "POST immorenters" "${renterid}"

api "${tmp}/renterget.json" "GET the new immorenter" 200 "${adminkey}" "${apibase}/ultimateimmo/immorenters/${renterid}" || true
expect "the renter ref on the read" "$(jsonv "${tmp}/renterget.json" 'd["ref"]')" "CISMAPI-RENTER"

api "${tmp}/renterput.json" "PUT the new immorenter" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data '{"lastname":"Cismoke-Renamed"}' \
	-X PUT \
	"${apibase}/ultimateimmo/immorenters/${renterid}" || true
expect "the renamed renter lastname" "$(jsonv "${tmp}/renterput.json" 'd["lastname"]')" "Cismoke-Renamed"

api "${tmp}/rent.json" "POST immorents" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"ref\":\"CISMAPI-RENT\",\"fk_property\":${propertyid},\"fk_owner\":${ownerid},\"fk_renter\":${renterid},\"location_type_id\":1,\"rentamount\":750,\"chargesamount\":50,\"totalamount\":800,\"deposit\":750,\"periode\":1,\"date_start\":${now},\"date_end\":${yearlater},\"date_next_rent\":${now},\"status\":1}" \
	"${apibase}/ultimateimmo/immorents" || true
rentid=$(jsonv "${tmp}/rent.json" 'd')
expectid "POST immorents" "${rentid}"

api "${tmp}/rentput.json" "PUT the new immorent" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data '{"rentamount":800}' \
	-X PUT \
	"${apibase}/ultimateimmo/immorents/${rentid}" || true
expect "the updated rent amount" "$(jsonv "${tmp}/rentput.json" 'float(d["rentamount"]) == 800')" "True"

api "${tmp}/receipt.json" "POST immoreceipts" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"ref\":\"CISMAPI-RECEIPT\",\"label\":\"CISMAPI receipt\",\"fk_rent\":${rentid},\"fk_property\":${propertyid},\"fk_renter\":${renterid},\"fk_owner\":${ownerid},\"rentamount\":800,\"chargesamount\":60,\"date_echeance\":${now},\"date_start\":${now},\"date_end\":${yearlater},\"paye\":0,\"status\":0}" \
	"${apibase}/ultimateimmo/immoreceipts" || true
receiptid=$(jsonv "${tmp}/receipt.json" 'd')
expectid "POST immoreceipts" "${receiptid}"

api "${tmp}/receiptget.json" "GET the new immoreceipt" 200 "${adminkey}" "${apibase}/ultimateimmo/immoreceipts/${receiptid}" || true
expect "the receipt ref on the read" "$(jsonv "${tmp}/receiptget.json" 'd["ref"]')" "CISMAPI-RECEIPT"

# A missing id answers 404, the instance routes never answer 200 on
# an empty fetch.
api "${tmp}/rent404.json" "GET a missing immorent" 404 "${adminkey}" "${apibase}/ultimateimmo/immorents/999999999" || true

# The deletes walk the chain back up: receipt, rent, property,
# renter, owner, each one a plain DELETE on its id.
api "${tmp}/r_del.json" "DELETE the immoreceipt" 200 "${adminkey}" -X DELETE "${apibase}/ultimateimmo/immoreceipts/${receiptid}" || true
expect "the receipt delete success code" "$(jsonv "${tmp}/r_del.json" 'd["success"]["code"]')" "200"
api "${tmp}/r_del404.json" "GET the deleted immoreceipt" 404 "${adminkey}" "${apibase}/ultimateimmo/immoreceipts/${receiptid}" || true

# The phase 2 workflow routes. The generate route creates the
# receipts of a set of rents the way the addall screen of the receipt
# card does, validate moves the generated receipt out of draft and
# answers 409 on a receipt already validated, and the addtobank route
# writes a payment into a bank account of the core banque module,
# activated by the CI setup. The payment mode and the country of the
# bank account come from the core setup dictionaries, the way a user
# picks them in the forms, and the payment itself is created through
# the CRUD route with the amounts map create() reads. The payment is
# deleted before the receipts, so the deletes of the chain below stay
# the last ones to run.
api "${tmp}/paytypes.json" "GET the core payment types" 200 "${adminkey}" "${apibase}/setup/dictionary/payment_types" || true
paymentmodeid=$(jsonv "${tmp}/paytypes.json" '[r["id"] for r in d if r["code"] == "LIQ"][0] if any(r["code"] == "LIQ" for r in d) else ""')
expectid "GET the core payment types (the base data must ship the LIQ mode)" "${paymentmodeid}"

api "${tmp}/gen.json" "POST immoreceipts/generate" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"rentids\":[${rentid}],\"label\":\"CISMAPI generate\",\"date_echeance\":${now},\"date_start\":${now},\"date_end\":${yearlater}}" \
	"${apibase}/ultimateimmo/immoreceipts/generate" || true
genid=$(jsonv "${tmp}/gen.json" 'd["ids"][0] if d.get("ids") else ""')
expectid "POST immoreceipts/generate" "${genid}"

api "${tmp}/genget.json" "GET the generated immoreceipt" 200 "${adminkey}" "${apibase}/ultimateimmo/immoreceipts/${genid}" || true
expect "the generated receipt fk_rent" "$(jsonv "${tmp}/genget.json" 'int(d["fk_rent"])')" "${rentid}"
expect "the generated receipt rentamount read back from the rent row" "$(jsonv "${tmp}/genget.json" 'float(d["rentamount"]) == 800')" "True"

api "${tmp}/genval.json" "POST immoreceipts/{id}/validate" 200 "${adminkey}" -X POST "${apibase}/ultimateimmo/immoreceipts/${genid}/validate" || true
expect "the validate success code" "$(jsonv "${tmp}/genval.json" 'd["success"]["code"]')" "200"
expect "the validate message carries the new ref" "$(jsonv "${tmp}/genval.json" 'd["success"]["message"].startswith("ImmoReceipt validated (ref=")')" "True"

api "${tmp}/genval409.json" "validate the receipt again" 409 "${adminkey}" -X POST "${apibase}/ultimateimmo/immoreceipts/${genid}/validate" || true

api "${tmp}/payment.json" "POST immopayments" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"ref\":\"CISMAPI-PAYMENT\",\"fk_payment\":1,\"date_payment\":${now},\"status\":1,\"amount\":850,\"amounts\":{\"${genid}\":850},\"fk_receipt\":${genid},\"fk_rent\":${rentid},\"fk_property\":${propertyid},\"fk_renter\":${renterid},\"fk_mode_reglement\":${paymentmodeid}}" \
	"${apibase}/ultimateimmo/immopayments" || true
paymentid=$(jsonv "${tmp}/payment.json" 'd')
expectid "POST immopayments" "${paymentid}"

api "${tmp}/country.json" "GET the France country id" 200 "${adminkey}" "${apibase}/setup/dictionary/countries/byCode/FR" || true
countryid=$(jsonv "${tmp}/country.json" 'str(d.get("id", ""))')
expectid "GET the France country id" "${countryid}"

api "${tmp}/bank.json" "POST bankaccounts" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"ref\":\"CISMAPI-BANK\",\"label\":\"Ci Smoke Bank Account\",\"type\":1,\"currency_code\":\"EUR\",\"country_id\":${countryid}}" \
	"${apibase}/bankaccounts" || true
bankaccountid=$(jsonv "${tmp}/bank.json" 'd')
expectid "POST bankaccounts" "${bankaccountid}"

api "${tmp}/atb.json" "POST immopayments/{id}/addtobank" 200 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"accountid\":${bankaccountid},\"label\":\"CISMAPI bank line\"}" \
	"${apibase}/ultimateimmo/immopayments/${paymentid}/addtobank" || true
expect "the addtobank success code" "$(jsonv "${tmp}/atb.json" 'd["success"]["code"]')" "200"

api "${tmp}/atb409.json" "add the payment to the bank account again" 409 "${adminkey}" \
	-H 'Content-Type: application/json' \
	--data "{\"accountid\":${bankaccountid}}" \
	"${apibase}/ultimateimmo/immopayments/${paymentid}/addtobank" || true

api "${tmp}/blines.json" "GET the lines of the bank account" 200 "${adminkey}" "${apibase}/bankaccounts/${bankaccountid}/lines" || true
# The core Account::create() writes the initial Sold line of the
# account, so the payment line is matched on its label, never on the
# count of the lines.
expect "the bank account holds the payment line" "$(jsonv "${tmp}/blines.json" 'len([l for l in d if l.get("label") == "CISMAPI bank line"])')" "1"

api "${tmp}/p_del.json" "DELETE the immopayment" 200 "${adminkey}" -X DELETE "${apibase}/ultimateimmo/immopayments/${paymentid}" || true
expect "the payment delete success code" "$(jsonv "${tmp}/p_del.json" 'd["success"]["code"]')" "200"
api "${tmp}/gen_del.json" "DELETE the generated immoreceipt" 200 "${adminkey}" -X DELETE "${apibase}/ultimateimmo/immoreceipts/${genid}" || true
expect "the generated receipt delete success code" "$(jsonv "${tmp}/gen_del.json" 'd["success"]["code"]')" "200"

api "${tmp}/rent_del.json" "DELETE the immorent" 200 "${adminkey}" -X DELETE "${apibase}/ultimateimmo/immorents/${rentid}" || true
api "${tmp}/prop_del.json" "DELETE the immoproperty" 200 "${adminkey}" -X DELETE "${apibase}/ultimateimmo/immoproperties/${propertyid}" || true
api "${tmp}/renter_del.json" "DELETE the immorenter" 200 "${adminkey}" -X DELETE "${apibase}/ultimateimmo/immorenters/${renterid}" || true
api "${tmp}/owner_del.json" "DELETE the immoowner" 200 "${adminkey}" -X DELETE "${apibase}/ultimateimmo/immoowners/${ownerid}" || true

# The read-only key of the activation: module read only, so the
# lists answer and every write is refused. The instance routes of
# that key would need the societe client voir right on fk_soc
# columns the module tables do not carry (checkUserAccessToObject),
# so the list is the read the smoke asserts.
api "${tmp}/ro_list.json" "GET immorenters with the read-only key" 200 "${readonlykey}" "${apibase}/ultimateimmo/immorenters?limit=1" || true
expect "the read-only list answers an array" "$(jsonv "${tmp}/ro_list.json" 'isinstance(d, list)')" "True"
api "${tmp}/ro_auth.json" "GET authorizations with the read-only key" 200 "${readonlykey}" "${apibase}/ultimateimmo/authorizations" || true
expect "the read-only key is not admin" "$(jsonv "${tmp}/ro_auth.json" 'd["user"]["admin"]')" "False"
expect "the read-only key reads immorenters" "$(jsonv "${tmp}/ro_auth.json" '[r["GET"] for r in d["routes"] if r["route"] == "immorenters"][0]')" "True"
expect "the read-only key cannot write immorenters" "$(jsonv "${tmp}/ro_auth.json" '[r["POST"] for r in d["routes"] if r["route"] == "immorenters"][0]')" "False"
api "${tmp}/ro_post.json" "POST immorenters with the read-only key" 403 "${readonlykey}" \
	-H 'Content-Type: application/json' \
	--data '{"ref":"CISMAPI-REFUSED","civility_id":3,"firstname":"No","lastname":"Write","birth":631152000,"status":1}' \
	"${apibase}/ultimateimmo/immorenters" || true
api "${tmp}/ro_del.json" "DELETE immorenters with the read-only key" 403 "${readonlykey}" -X DELETE "${apibase}/ultimateimmo/immorenters/999999999" || true

api "${tmp}/ro_gen.json" "POST immoreceipts/generate with the read-only key" 403 "${readonlykey}" \
	-H 'Content-Type: application/json' \
	--data '{"rentids":[1],"date_echeance":1,"date_start":1,"date_end":1}' \
	"${apibase}/ultimateimmo/immoreceipts/generate" || true
api "${tmp}/ro_atb.json" "POST immopayments/{id}/addtobank with the read-only key" 403 "${readonlykey}" \
	-H 'Content-Type: application/json' \
	--data '{"accountid":1}' \
	"${apibase}/ultimateimmo/immopayments/999999999/addtobank" || true

# The integrated MCP server of the core ai module (Dolibarr 24 and
# newer), the key .ci/scripts/activate-module.php seeds. A release
# without the ai module (20.0.x) answers 404 on the endpoint, so the
# probe decides whether the block runs at all; the block proves the
# module registration (initialize, the tools of the routes map), a
# tools/call of the authorizations answer, one save/get/delete round
# trip through the tools and the 401 of a request without the key.
mcpurl="${base}/ai/server/mcp_server.php"
mcpkey='ci-ultimateimmo-mcp-key'

# mcp <file> <what> <expected code> <key> <json request>
mcp() {
	local file="$1" what="$2" want="$3" key="$4" body="$5" code
	local -a headers
	headers=(-H 'Content-Type: application/json')
	if [ -n "${key}" ]; then
		headers+=(-H "X-API-Key: ${key}")
	fi
	code=$(curl -sS -o "${file}" -w '%{http_code}' -X POST "${headers[@]}" --data "${body}" "${mcpurl}")
	if [ "${code}" != "${want}" ]; then
		echo "ERROR: ${what} answered ${code}, expected ${want} :: $(head -c 280 "${file}" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
		failed=1
		return 1
	fi
	return 0
}

# mcpexpect <what> <actual> <wanted> <file>: the expect of the MCP
# block, with the raw JSON-RPC answer riding on the failure line:
# the tool refusals live in its error message, an assert alone
# would hide them.
mcpexpect() {
	if [ "$2" != "$3" ]; then
		echo "ERROR: $1 is '$2', expected '$3' :: $(head -c 400 "$4" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
		failed=1
	fi
}

mcprobe=$(curl -sS -o "${tmp}/mcp_probe.json" -w '%{http_code}' -X POST -H 'Content-Type: application/json' --data '{"jsonrpc":"2.0","id":0,"method":"ping","params":{}}' "${mcpurl}")
if [ "${mcprobe}" = "404" ]; then
	echo "  mcp smoke: no ai module on this release, skipped"
elif [ "${mcprobe}" != "401" ]; then
	echo "ERROR: the mcp server probe answered ${mcprobe}, expected 401 without a key or 404 without the ai module :: $(head -c 280 "${tmp}/mcp_probe.json" 2>/dev/null | tr -s ' \n' ' ')"
	failed=1
else
	mcp "${tmp}/mcp_init.json" "mcp initialize" 200 "${mcpkey}" '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"ci-smoke","version":"1"}}}' || true
	mcpexpect "the mcp server name" "$(jsonv "${tmp}/mcp_init.json" 'd["result"]["serverInfo"]["name"]')" "Dolibarr MCP Server" "${tmp}/mcp_init.json"
	mcp "${tmp}/mcp_401.json" "mcp initialize without a key" 401 "" '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{}}' || true

	mcp "${tmp}/mcp_tools.json" "mcp tools/list" 200 "${mcpkey}" '{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}' || true
	mcpexpect "mcp tools/list carries the authorizations tool" "$(jsonv "${tmp}/mcp_tools.json" '"ultimateimmo_authorizations" in [x["name"] for x in d["result"]["tools"]]')" "True" "${tmp}/mcp_tools.json"
	mcpexpect "mcp tools/list carries the owner search tool" "$(jsonv "${tmp}/mcp_tools.json" '"ultimateimmo_immoowners_search" in [x["name"] for x in d["result"]["tools"]]')" "True" "${tmp}/mcp_tools.json"
	mcpexpect "mcp tools/list carries the owner save tool" "$(jsonv "${tmp}/mcp_tools.json" '"ultimateimmo_immoowners_save" in [x["name"] for x in d["result"]["tools"]]')" "True" "${tmp}/mcp_tools.json"
	mcpexpect "mcp tools/list carries no save tool of the dict routes" "$(jsonv "${tmp}/mcp_tools.json" '"ultimateimmo_immopropertytypes_save" in [x["name"] for x in d["result"]["tools"]]')" "False" "${tmp}/mcp_tools.json"

	mcp "${tmp}/mcp_auth.json" "mcp tools/call authorizations" 200 "${mcpkey}" '{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"ultimateimmo_authorizations","arguments":{}}}' || true
	mcpexpect "the mcp authorizations module" "$(jsonv "${tmp}/mcp_auth.json" 't["module"]')" "ultimateimmo" "${tmp}/mcp_auth.json"
	mcpexpect "the mcp authorizations allow immoowners GET" "$(jsonv "${tmp}/mcp_auth.json" '[r["GET"] for r in t["routes"] if r["route"] == "immoowners"][0]')" "True" "${tmp}/mcp_auth.json"
	mcpexpect "the mcp authorizations allow immoowners POST" "$(jsonv "${tmp}/mcp_auth.json" '[r["POST"] for r in t["routes"] if r["route"] == "immoowners"][0]')" "True" "${tmp}/mcp_auth.json"

	mcp "${tmp}/mcp_owner.json" "mcp tools/call immoowners save" 200 "${mcpkey}" '{"jsonrpc":"2.0","id":4,"method":"tools/call","params":{"name":"ultimateimmo_immoowners_save","arguments":{"data":{"ref":"CISMMCP-OWNER","civility_id":3,"firstname":"Marie","lastname":"Cismcp","email":"cismcp-owner@example.com","address":"1 rue de la Gare","zip":"75001","town":"Paris","phone":"0102030405","status":1}}}}' || true
	mcpownerid=$(jsonv "${tmp}/mcp_owner.json" 'str(t["id"]) if isinstance(t, dict) and isinstance(t.get("id"), int) else ""')
	if ! printf '%s' "${mcpownerid}" | grep -qE '^[1-9][0-9]*$'; then
		echo "ERROR: mcp tools/call immoowners save returned '${mcpownerid}', expected the id of the new record :: $(head -c 400 "${tmp}/mcp_owner.json" 2>/dev/null | tr -d '\r' | tr -s ' \n' ' ')"
		failed=1
	fi

	mcp "${tmp}/mcp_ownerget.json" "mcp tools/call immoowners get" 200 "${mcpkey}" "{\"jsonrpc\":\"2.0\",\"id\":5,\"method\":\"tools/call\",\"params\":{\"name\":\"ultimateimmo_immoowners_get\",\"arguments\":{\"id\":${mcpownerid}}}}" || true
	mcpexpect "the mcp owner ref on the read" "$(jsonv "${tmp}/mcp_ownerget.json" 't["ref"]')" "CISMMCP-OWNER" "${tmp}/mcp_ownerget.json"

	mcp "${tmp}/mcp_ownerdel.json" "mcp tools/call immoowners delete" 200 "${mcpkey}" "{\"jsonrpc\":\"2.0\",\"id\":6,\"method\":\"tools/call\",\"params\":{\"name\":\"ultimateimmo_immoowners_delete\",\"arguments\":{\"id\":${mcpownerid}}}}" || true
	mcpexpect "the mcp owner delete success code" "$(jsonv "${tmp}/mcp_ownerdel.json" 't["success"]["code"]')" "200" "${tmp}/mcp_ownerdel.json"

	mcp "${tmp}/mcp_owner404.json" "mcp tools/call immoowners get of the deleted owner" 200 "${mcpkey}" "{\"jsonrpc\":\"2.0\",\"id\":7,\"method\":\"tools/call\",\"params\":{\"name\":\"ultimateimmo_immoowners_get\",\"arguments\":{\"id\":${mcpownerid}}}}" || true
	mcpexpect "the mcp get of the deleted owner answers the JSON-RPC error code" "$(jsonv "${tmp}/mcp_owner404.json" 'd["error"]["code"]')" "-32000" "${tmp}/mcp_owner404.json"

	# The MCP protocol hides the message of a refused tool behind a
	# generic Internal server error: the real message lives in the
	# ERR lines of dolibarr.log, and the DEBUG lines around it carry
	# the SQL of the failing request. Print those lines on failure,
	# unconditionally, the annotation then names the refusal.
	if [ "${failed}" -ne 0 ]; then
		# The lines are joined into two ERROR lines only: the
		# annotation step of the workflow carries a limited number
		# of annotations, one line per log entry would push the
		# interesting lines out of them.
		mcplog="${DOLIBARR_DOCUMENTS_ROOT:-}/dolibarr.log"
		if [ -f "${mcplog}" ]; then
			mcpdiag=$(grep -ai 'Internal error' "${mcplog}" | tail -3 | cut -c1-180 | tr '\n' '|' | tr -s ' ')
			echo "ERROR: mcp diagnostics, the [MCP] Internal error lines of dolibarr.log: ${mcpdiag}"
			mcpdiag=$(grep -aiE 'McpHandler|\[MCP' "${mcplog}" | tail -8 | cut -c1-160 | tr '\n' '|' | tr -s ' ')
			echo "ERROR: mcp diagnostics, the [MCP] and [McpHandler] lines of dolibarr.log: ${mcpdiag}"
			mcpdiag=$(tail -12 "${mcplog}" | cut -c1-160 | tr '\n' '|' | tr -s ' ')
			echo "ERROR: mcp diagnostics, the last lines of dolibarr.log: ${mcpdiag}"
		else
			echo "ERROR: mcp diagnostics: dolibarr.log does not exist"
		fi
	fi
fi

if [ "${failed}" -eq 0 ]; then
	echo "  api smoke: status, authorizations, the CRUD round trip and the read-only refusals all green"
fi
exit "${failed}"
