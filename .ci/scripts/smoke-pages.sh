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
# Serves the CI instance and opens every page of the module, requiring
# each one to answer 200, hold no PHP error, and carry the marker of an
# allowed view: a page that answers 200 with the error inside (or a
# forbidden zone, which Dolibarr also answers with 200) is a failure,
# not a pass. Provenance: adapted from
# mdeweerd/dolibarr_module_bankimport (.ci/scripts/smoke-pages.sh);
# the page list lives in .ci/smoke-pages.txt so a page added to the
# module is a one-line change there.
set -uo pipefail

htdocs="${DOLIBARR_HTDOCS:?DOLIBARR_HTDOCS must point at the htdocs directory}"
port="${SMOKE_PORT:-8080}"
log="${SMOKE_LOG:-php-server.log}"
inventory="$(cd "$(dirname "$0")/.." && pwd)/smoke-pages.txt"

# Through a router on purpose: the built-in server serves from the
# directory it was started in, while the module pages include
# main.inc.php through paths relative to their own directory. The
# router runs each requested page from the directory of that page,
# the way Apache serves.
router="$(cd "$(dirname "$0")" && pwd)/smoke-router.php"
dolibarr_log="${DOLIBARR_DOCUMENTS_ROOT:-}/dolibarr.log"
# Only this step's requests are judged below: the functional test
# ran against the same instance before, and its log entries are
# not this step's failures. The Dolibarr file log (enabled by the
# activation at DEBUG level) starts empty here.
if [ -f "${dolibarr_log}" ]; then
	rm -f "${dolibarr_log}"
fi
php -S "127.0.0.1:${port}" -t "${htdocs}" "${router}" > "${log}" 2>&1 &
server=$!
trap 'kill "${server}" 2>/dev/null || true' EXIT
for _ in $(seq 1 30); do
	if curl -fsS -o /dev/null "http://127.0.0.1:${port}/index.php"; then
		break
	fi
	sleep 1
done

# What the served pages will gate on: a fresh CLI process reads the
# same instance the way the pages do. A page that answers 200 without
# its marker while this prints the module on points at the page path,
# not at the activation, so keep the precheck output next to the
# failures.
php "$(dirname "$0")/smoke-precheck.php" || true

# Core pages first, then every page of the module listed in
# .ci/smoke-pages.txt; the module pages are read as user 1, who holds
# the module rights after .ci/scripts/activate-module.php granted them
# the way the Permissions tab of the user card does.
pages=(
	"/index.php"
	"/admin/modules.php"
)
while IFS= read -r page; do
	case "${page}" in ''|\#*) continue ;; esac
	pages+=("${page}")
done < "${inventory}"

tmp=$(mktemp -d)
failed=0
for page in "${pages[@]}"; do
	body="${tmp}/page-$(echo "${page}" | tr '/?=&' '____').html"
	code=$(curl -sS -o "${body}" -w '%{http_code}' "http://127.0.0.1:${port}${page}")
	# The built-in server writes the PHP errors to its own log, and
	# Dolibarr prints them in the page as well when it is not in
	# production mode: both are read.
	if [ "${code}" != "200" ]; then
		# A 404 or a 500 has no Location header: the empty grep would end
		# the step before the error line under pipefail, so it may find
		# nothing.
		location=$(curl -sS -o /dev/null -D - "http://127.0.0.1:${port}${page}" | { grep -i '^location:' || true; } | tr -d '\r')
		echo "ERROR: ${page} answered ${code} ${location}"
		failed=1
	elif grep -qiE '(Fatal error|Parse error|Uncaught [A-Za-z]*(Error|Exception)|(Warning|Deprecated|Notice):.*on line)' "${body}"; then
		echo "ERROR: ${page} holds a PHP error or warning"
		grep -iE -m3 '(Fatal error|Parse error|Uncaught |Warning:|Deprecated:|Notice:)' "${body}" | cut -c1-300
		failed=1
	else
		# A page that answers 200 without its feature is the "200 with
		# the error inside" failure the CI must catch. The pages of this
		# module all print the Dolibarr main area (id-right), which a
		# forbidden zone or an empty shell of main.inc.php does not;
		# the endpoints that emit CSS/JS/JSON instead of a page (css,
		# js, ajax, public) carry no such marker and only need the 200
		# and the no-PHP-error checks above.
		expect='id="id-right"'
		case "${page}" in
			/custom/ultimateimmo/css/*|/custom/ultimateimmo/js/*|/custom/ultimateimmo/ajax/*|/custom/ultimateimmo/public/*)
				expect=''
				;;
		esac
		if [ -n "${expect}" ] && ! grep -qF -- "${expect}" "${body}"; then
			# The page text says what the markers cannot: an empty shell
			# of main.inc.php, a forbidden zone or an unexpected answer all
			# look the same without it.
			text=$(perl -0777 -pe 's/<script\b[^>]*>.*?<\/script>//gs; s/<style\b[^>]*>.*?<\/style>//gs' "${body}" | sed 's/<[^>]*>/ /g' | tr -s ' \t\n\r' ' ' | cut -c1-340)
			echo "ERROR: ${page} answers 200 without its expected marker ('${expect}' missing): ${text}"
			failed=1
		else
			echo "  200  ${page}  ($(wc -c < "${body}") bytes)"
		fi
	fi
done

# The dictionary tabs are the one place where a pure page smoke
# reads a state a user never runs: the module data fills dicts 2
# to 6 only, and a user receives the diagnostic, compteur-type
# and indice tables empty (upstream ships no data for them) and
# fills them through the add form of dict.php. Exercise exactly
# that, from the empty state the module ships: add a row through
# the POST form (the session cookie and the token of the page,
# the actionadd submit the form carries), read the row back,
# open the edit form, update the row through actionmodify, toggle
# it with the activate and disable links, walk the delete
# confirmation and remove the row again. The smoke then judges
# the add, render, edit, toggle and delete paths a user runs on
# the dict tabs, and no row enters the database behind the back
# of the code under test. Tab 6 (cost types) stays out: its
# dictionary INSERT targets a table that does not exist, and
# the cost types have their own management pages (TODO.md,
# known limitations).
dict_marker='CISMDICT'
base="http://127.0.0.1:${port}"

dict_request() {
	# dict_request <file> <what> <url> [curl arguments...]
	local file="$1" what="$2" url="$3" code
	shift 3
	code=$(curl -sS -L -o "${file}" -w '%{http_code}' "$@" "${base}${url}")
	if [ "${code}" != "200" ]; then
		echo "ERROR: ${what} answered ${code}"
		failed=1
		return 1
	fi
	if grep -qiE '(Fatal error|Parse error|Uncaught [A-Za-z]*(Error|Exception)|(Warning|Deprecated|Notice):.*on line)' "${file}"; then
		echo "ERROR: ${what} holds a PHP error or warning"
		grep -iE -m3 '(Fatal error|Parse error|Uncaught |Warning:|Deprecated:|Notice:)' "${file}" | cut -c1-300
		failed=1
		return 1
	fi
	return 0
}

dict_workflow() {
	# dict_workflow <tabid> <add field>... -- <modify field>...
	local tabid="$1" addfields=() modifyfields=() jar file page what token rowid postargs field code
	shift
	addfields=()
	while [ $# -gt 0 ] && [ "$1" != "--" ]; do
		addfields+=("$1")
		shift
	done
	[ $# -gt 0 ] && shift
	modifyfields=("$@")

	jar="${tmp}/dict-${tabid}-cookies"
	file="${tmp}/dict-${tabid}.html"
	page="/custom/ultimateimmo/dict.php?id=${tabid}"
	what="dict.php?id=${tabid}"

	# The tab first: it opens the session (the cookie jar) and
	# prints the token the add form posts.
	if ! dict_request "${file}" "${what} on the read" "${page}" -b "${jar}" -c "${jar}"; then
		return
	fi
	token=$(grep -o 'name="token" value="[^"]*"' "${file}" | head -1 | sed -e 's/.*value="//' -e 's/"$//')
	if [ -z "${token}" ]; then
		echo "ERROR: ${what} carries no token to add a row with"
		failed=1
		return
	fi

	# Add, the way the form does (the submit button is actionadd).
	postargs=(-b "${jar}" -c "${jar}" --data-urlencode "token=${token}" --data-urlencode "actionadd=Add")
	for field in "${addfields[@]}"; do
		postargs+=(--data-urlencode "${field}")
	done
	if ! dict_request "${file}" "${what} on the add" "${page}" "${postargs[@]}"; then
		return
	fi

	# The row must be rendered now, and its rowid is the one its
	# own toggle link carries.
	if ! dict_request "${file}" "${what} after the add" "${page}" -b "${jar}" -c "${jar}"; then
		return
	fi
	if ! grep -qF -- "${dict_marker}" "${file}"; then
		echo "ERROR: ${what} does not render the added row"
		failed=1
		return
	fi
	rowid=$(perl -0777 -ne "print \$1 if /${dict_marker}(?:(?!<\/tr>).)*?rowid=(\d+)/s" "${file}")
	if [ -z "${rowid}" ]; then
		echo "ERROR: ${what} renders the added row without its rowid"
		failed=1
		return
	fi

	# The edit form, then the update through actionmodify.
	if ! dict_request "${file}" "${what} on the edit form" "${page}&rowid=${rowid}&action=edit&token=${token}" -b "${jar}" -c "${jar}"; then
		return
	fi
	postargs=(-b "${jar}" -c "${jar}" --data-urlencode "token=${token}" --data-urlencode "actionmodify=Modify" --data-urlencode "rowid=${rowid}")
	for field in "${modifyfields[@]}"; do
		postargs+=(--data-urlencode "${field}")
	done
	if ! dict_request "${file}" "${what} on the modify" "${page}" "${postargs[@]}"; then
		return
	fi

	# Toggle, the way the page does it: plain GET links.
	if ! dict_request "${file}" "${what} on disable" "${page}&rowid=${rowid}&action=disable&token=${token}" -b "${jar}" -c "${jar}"; then
		return
	fi
	if ! grep -qF -- "${dict_marker}" "${file}"; then
		echo "ERROR: ${what} does not render the row after disable"
		failed=1
		return
	fi
	if ! dict_request "${file}" "${what} on activate" "${page}&rowid=${rowid}&action=activate&token=${token}" -b "${jar}" -c "${jar}"; then
		return
	fi

	# Delete: the confirmation page of the link, then the
	# confirmed delete the dialog posts.
	if ! dict_request "${file}" "${what} on the delete confirmation" "${page}&rowid=${rowid}&action=delete&token=${token}" -b "${jar}" -c "${jar}"; then
		return
	fi
	if ! dict_request "${file}" "${what} on the delete" "${page}" -b "${jar}" -c "${jar}" \
		--data-urlencode "token=${token}" --data-urlencode "action=confirm_delete" \
		--data-urlencode "confirm=yes" --data-urlencode "rowid=${rowid}"; then
		return
	fi

	# The row must be gone.
	if ! dict_request "${file}" "${what} after the delete" "${page}" -b "${jar}" -c "${jar}"; then
		return
	fi
	if grep -qF -- "${dict_marker}" "${file}"; then
		echo "ERROR: ${what} still renders the deleted row"
		failed=1
		return
	fi
	echo "  ok   ${what} add, read, edit, toggle, delete (rowid ${rowid})"
}

dict_workflow 1 code="${dict_marker}" 'label=CI smoke dict row' -- code="${dict_marker}" 'label=CI smoke dict row 2'
dict_workflow 2 code="${dict_marker}" 'label=CI smoke dict row' -- code="${dict_marker}" 'label=CI smoke dict row 2'
dict_workflow 3 code="${dict_marker}" 'label=CI smoke dict row' -- code="${dict_marker}" 'label=CI smoke dict row 2'
dict_workflow 4 code="${dict_marker}" 'label=CI smoke dict row' -- code="${dict_marker}" 'label=CI smoke dict row 2'
dict_workflow 5 code="${dict_marker}" 'label=CI smoke dict row' -- code="${dict_marker}" 'label=CI smoke dict row 2'
dict_workflow 7 ref="${dict_marker}" 'label=CI smoke dict row' -- ref="${dict_marker}" 'label=CI smoke dict row 2'
dict_workflow 8 "type_indice=${dict_marker}" 'amount=1.25' date_start_addday=1 date_start_addmonth=1 date_start_addyear=2026 date_end_addday=31 date_end_addmonth=12 date_end_addyear=2026 \
	-- "type_indice=${dict_marker}" 'amount=1.5' date_start_editday=2 date_start_editmonth=2 date_start_edityear=2026 date_end_editday=30 date_end_editmonth=11 date_end_edityear=2026

# The left menu opens the two generation pages with plain GETs:
# "Generate receipts" and "Add all payments" used to carry
# action=createall, which the CSRF protection of a hardened user
# (MAIN_SECURITY_CSRF_WITH_TOKEN 3, the level the activation now
# sets) refuses on a GET, so both menu entries answered 403. The
# receipt entry now carries no action and the card defaults to
# its generation form, the payment entry carries
# actionlist=createall, a parameter the CSRF check never reads
# and the card renders its payment list on. Require both menu
# targets to answer the form the menu stands for.
if ! dict_request "${tmp}/menu-receipt.html" "the receipt card of the Generate-receipts menu" "/custom/ultimateimmo/receipt/immoreceipt_card.php" \
	|| ! grep -qF 'name="action" value="addall"' "${tmp}/menu-receipt.html"; then
	echo "ERROR: the receipt card answers no generation form on the menu GET"
	failed=1
fi
if ! dict_request "${tmp}/menu-payment.html" "the payment card of the Add-all-payments menu" "/custom/ultimateimmo/payment/immopayment_card.php?actionlist=createall" \
	|| ! grep -qF 'name="button_addallpayment"' "${tmp}/menu-payment.html"; then
	echo "ERROR: the payment card answers no generation form on the menu GET"
	failed=1
fi

# The preadcharges card is the target of the cost-repartition
# menu entry. The page drafts a year selection whose repartition
# screen has never been implemented (upstream carries the same
# stub), and the "List" submit used to land on an empty center:
# the card must answer its year form on the bare GET, and the
# submit without a year must come back to that form. A year the
# CI instance cannot offer (no adjust cost type is configured,
# the selector stays empty) stays out of the walk: the smoke
# reads the states a user of the shipped module runs.
preadjar="${tmp}/preadcharges-cookies"
if ! dict_request "${tmp}/preadcharges.html" "the preadcharges card on the bare GET" "/custom/ultimateimmo/cost/immopreadcharges_card.php" \
	-b "${preadjar}" -c "${preadjar}" \
	|| ! grep -qF 'name="action" value="add"' "${tmp}/preadcharges.html"; then
	echo "ERROR: the preadcharges card answers no year form on the bare GET"
	failed=1
fi
token=$(grep -o 'name="token" value="[^"]*"' "${tmp}/preadcharges.html" | head -1 | sed -e 's/.*value="//' -e 's/"$//')
if [ -z "${token}" ]; then
	echo "ERROR: the preadcharges year form carries no token to submit with"
	failed=1
fi
if [ -n "${token}" ]; then
	if ! dict_request "${tmp}/preadcharges.html" "the preadcharges card on the List submit without a year" "/custom/ultimateimmo/cost/immopreadcharges_card.php" \
		-b "${preadjar}" -c "${preadjar}" \
		--data-urlencode "token=${token}" --data-urlencode 'action=add'; then
		:
	fi
	if ! grep -qF 'name="action" value="add"' "${tmp}/preadcharges.html"; then
		echo "ERROR: the preadcharges List submit does not come back to the year form"
		failed=1
	fi
fi

# The compteur card completes the dict workflows with the one
# write path they do not cover: the card create. The ref of
# ImmoCompteur carries notnull without a default and visible 2,
# so the create form never printed it and every form create
# died on ErrorFieldRequired before ImmoCompteur::create()
# could overwrite the ref with the rowid; the ref defaults to
# '(PROV)' now, the way ImmoRent does. Walk what a user runs,
# from the state the module ships: add a type row through the
# dict tab 7 form, require it in the selector of the create
# form (the (active:=:1) filter of compteur_type_id must read
# it back), add the compteur through the form POST, read the
# statement on the card, edit it through the update POST,
# delete it through the confirmation, and remove the type row
# again.
compteur_marker='CISMCTYPE'
compteur_workflow() {
	local jar="${tmp}/compteur-cookies"
	local file="${tmp}/compteur.html"
	local dict_page='/custom/ultimateimmo/dict.php?id=7'
	local page='/custom/ultimateimmo/compteur/immocompteur_card.php'
	local token rowid compteurid

	if ! dict_request "${file}" 'dict.php?id=7 on the type read for the compteur' "${dict_page}" -b "${jar}" -c "${jar}"; then
		return
	fi
	token=$(grep -o 'name="token" value="[^"]*"' "${file}" | head -1 | sed -e 's/.*value="//' -e 's/"$//')
	if [ -z "${token}" ]; then
		echo "ERROR: dict.php?id=7 carries no token to add a compteur type with"
		failed=1
		return
	fi
	if ! dict_request "${file}" 'dict.php?id=7 on the type add for the compteur' "${dict_page}" -b "${jar}" -c "${jar}" \
		--data-urlencode "token=${token}" --data-urlencode 'actionadd=Add' \
		--data-urlencode "ref=${compteur_marker}" --data-urlencode 'label=CI smoke compteur type'; then
		return
	fi
	if ! dict_request "${file}" 'dict.php?id=7 after the type add for the compteur' "${dict_page}" -b "${jar}" -c "${jar}"; then
		return
	fi
	rowid=$(perl -0777 -ne "print \$1 if /${compteur_marker}(?:(?!<\/tr>).)*?rowid=(\d+)/s" "${file}")
	if [ -z "${rowid}" ]; then
		echo "ERROR: dict.php?id=7 renders the added compteur type without its rowid"
		failed=1
		return
	fi

	if ! dict_request "${file}" 'the compteur card on the create form' "${page}?action=create" -b "${jar}" -c "${jar}"; then
		return
	fi
	if ! grep -qF -- "value=\"${rowid}\"" "${file}"; then
		echo "ERROR: the compteur card create form does not offer the added type"
		failed=1
		return
	fi
	token=$(grep -o 'name="token" value="[^"]*"' "${file}" | head -1 | sed -e 's/.*value="//' -e 's/"$//')
	if [ -z "${token}" ]; then
		echo "ERROR: the compteur card create form carries no token to add with"
		failed=1
		return
	fi

	# The create form posts a backtopage holding the __ID__
	# placeholder: on success the core add include substitutes the
	# new id and redirects to the card view, whose Modify button
	# carries the id the next step reads. Without it the core falls
	# back to the list, which renders the statement with no id link.
	# The Dolibarr file log at DEBUG level answers what the page
	# hides: read its window around the add when the id is missing.
	logstart=0
	if [ -f "${dolibarr_log}" ]; then
		logstart=$(wc -l < "${dolibarr_log}")
	fi
	# The jquery calendar posts a text input named date_relever next to
	# its hidden day/month/year inputs, and core gates every field on
	# GETPOSTISSET(fieldname): the POST must carry the text input too, or
	# the add loop skips the date and the insert answers
	# ErrorFieldRequired ImmoCompteurDateStatement. The raw value itself
	# is ignored for date fields, core rebuilds it from the parts.
	if ! dict_request "${file}" 'the compteur card on the add' "${page}" -b "${jar}" -c "${jar}" \
		--data-urlencode "token=${token}" --data-urlencode 'action=add' \
		--data-urlencode "backtopage=${page}?id=__ID__" \
		--data-urlencode "compteur_type_id=${rowid}" \
		--data-urlencode 'date_relever=06/15/2026' \
		--data-urlencode 'date_releverday=15' --data-urlencode 'date_relevermonth=6' --data-urlencode 'date_releveryear=2026' \
		--data-urlencode 'qty=1.25'; then
		return
	fi
	if ! grep -qF -- '1.25' "${file}"; then
		echo "ERROR: the compteur card does not render the added statement"
		failed=1
		return
	fi
	compteurid=$(perl -0777 -ne "print \$1 if /id=(\d+)&(?:amp;)?action=edit&(?:amp;)?token=/" "${file}")
	if [ -z "${compteurid}" ]; then
		echo "ERROR: the compteur card renders the added statement without its id"
		# The page text says what the markers cannot: an add that
		# failed and re-rendered its form, or a view without its
		# button, look the same without it.
		# The Dolibarr event messages print at llxFooter, at the end
		# of the page, so the excerpt carries the head of the main
		# area and the tail of the whole page. The ERROR prefix is on
		# purpose: the annotation step of the workflow surfaces only
		# the ERROR: lines of the smoke log.
		text=$(perl -0777 -pe 's/<script\b[^>]*>.*?<\/script>//gs; s/<style\b[^>]*>.*?<\/style>//gs; s/^.*?id="id-right"//s' "${file}" | sed 's/<[^>]*>/ /g' | tr -s ' \t\n\r' ' ' | cut -c1-1200)
		endtext=$(perl -0777 -pe 's/<script\b[^>]*>.*?<\/script>//gs; s/<style\b[^>]*>.*?<\/style>//gs' "${file}" | sed 's/<[^>]*>/ /g' | tr -s ' \t\n\r' ' ' | awk '{print substr($0, length($0)-599)}')
		# The event messages render as error/warning divs, or as a
		# jnotify call when the page runs its messages through ajax:
		# read both, the text tail only holds the footer box.
		msgs=$(grep -oE 'class="(error|warning)"[^>]*>[^<]{0,200}' "${file}" | head -4 | tr '\n' ' ' | cut -c1-200)
		jmsgs=$(grep -oE 'jnotify\("[^"]{0,300}' "${file}" | head -4 | tr '\n' ' ' | cut -c1-400)
		echo "ERROR: page text head: ${text}"
		echo "ERROR: page messages: ${msgs}"
		echo "ERROR: page jnotify messages: ${jmsgs}"
		echo "ERROR: page text end: ${endtext}"
		# The Dolibarr file log carries the SQL of the add and its
		# error at DEBUG level: the page only hides them.
		if [ -f "${dolibarr_log}" ]; then
			echo "ERROR: dolibarr.log window of the add:"
			tail -n +"$((logstart + 1))" "${dolibarr_log}" | grep -aiE 'immocompteur|ErrorFieldRequired|DB_ERROR|Mandatory|query fail' | tail -40 | cut -c1-260 | sed 's/^/ERROR: dolibarr.log window: /'
		fi
		failed=1
		return
	fi

	if ! dict_request "${file}" 'the compteur card on the edit form' "${page}?id=${compteurid}&action=edit" -b "${jar}" -c "${jar}"; then
		return
	fi
	token=$(grep -o 'name="token" value="[^"]*"' "${file}" | head -1 | sed -e 's/.*value="//' -e 's/"$//')
	if [ -z "${token}" ]; then
		echo "ERROR: the compteur card edit form carries no token to update with"
		failed=1
		return
	fi
	if ! dict_request "${file}" 'the compteur card on the update' "${page}" -b "${jar}" -c "${jar}" \
		--data-urlencode "token=${token}" --data-urlencode 'action=update' --data-urlencode "id=${compteurid}" \
		--data-urlencode "compteur_type_id=${rowid}" \
		--data-urlencode 'date_relever=06/15/2026' \
		--data-urlencode 'date_releverday=15' --data-urlencode 'date_relevermonth=6' --data-urlencode 'date_releveryear=2026' \
		--data-urlencode 'qty=2.5'; then
		return
	fi
	if ! grep -qF -- '2.50' "${file}"; then
		echo "ERROR: the compteur card does not render the updated statement"
		failed=1
		return
	fi

	if ! dict_request "${file}" 'the compteur card on the delete confirmation' "${page}?id=${compteurid}&action=delete&token=${token}" -b "${jar}" -c "${jar}"; then
		return
	fi
	if ! dict_request "${file}" 'the compteur card on the delete' "${page}" -b "${jar}" -c "${jar}" \
		--data-urlencode "token=${token}" --data-urlencode 'action=confirm_delete' \
		--data-urlencode 'confirm=yes' --data-urlencode "id=${compteurid}"; then
		return
	fi
	if grep -qF -- '2.50' "${file}"; then
		echo "ERROR: the compteur list still renders the deleted statement"
		failed=1
		return
	fi

	if ! dict_request "${file}" 'dict.php?id=7 on the type delete for the compteur' "${dict_page}" -b "${jar}" -c "${jar}" \
		--data-urlencode "token=${token}" --data-urlencode 'action=confirm_delete' \
		--data-urlencode 'confirm=yes' --data-urlencode "rowid=${rowid}"; then
		return
	fi
	if ! dict_request "${file}" 'dict.php?id=7 after the type delete for the compteur' "${dict_page}" -b "${jar}" -c "${jar}"; then
		return
	fi
	if grep -qF -- "${compteur_marker}" "${file}"; then
		echo "ERROR: dict.php?id=7 still renders the deleted compteur type"
		failed=1
		return
	fi
	echo "  ok   the compteur card add, read, edit, delete (compteur id ${compteurid})"
}
compteur_workflow

# The REST routes of the module run against the same instance, the
# way an api client does (the router serves the api entry with the
# PATH_INFO of its routes): the status of the core api, the
# authorizations answer, one full CRUD round trip through the
# rental chain and the refusal matrix of the read-only key. Its
# failures are this step's failures, and the log scans below read
# the api requests too.
if ! bash "$(dirname "$0")/api-smoke.sh"; then
	failed=1
fi

# The server log is scanned at the end. The core itself warns under
# the built-in server and the forced authentication of this CI
# (QUERY_STRING and SERVER_ADMIN in main.inc.php, dol_loginmesg in
# core/login/functions_forceuser.php): those warnings belong to
# Dolibarr, not to this module, and would fail every run. Only the
# lines of the module and of the router are failures here; the
# per-page body check above still catches any warning a module page
# prints, whatever file raised it.
loglines=$(grep -iE '(PHP (Fatal error|Parse error|Warning|Deprecated|Notice))' "${log}" | grep -E '/custom/ultimateimmo/|smoke-router\.php' || true)
if [ -n "${loglines}" ]; then
	echo "ERROR: the server log holds a PHP error or warning of the module"
	printf '%s\n' "${loglines}" | head -30 | cut -c1-300
	failed=1
fi

# Dolibarr's own log is read as well: its ERR/WARN entries hold
# the database errors and module log entries the PHP server log
# does not. The DEBUG lines only inform; the per-page body check
# and the server log above already hold the PHP warnings. The ERR
# line of the expected refusal of the MCP smoke (the get of the
# deleted owner answers a 404 the tools report as a refused
# route) belongs to the smoke traffic, not to the module.
if [ -n "${DOLIBARR_DOCUMENTS_ROOT:-}" ] && [ -f "${dolibarr_log}" ]; then
	loglines=$(grep -aE ' (ERR|WARN) ' "${dolibarr_log}" | grep -aE 'ultimateimmo' | grep -av 'answered 404 for the tool' || true)
	if [ -n "${loglines}" ]; then
		echo "ERROR: dolibarr.log holds an ERR/WARN entry of the module"
		printf '%s\n' "${loglines}" | head -30 | cut -c1-300 | sed 's/^/ERROR: dolibarr.log: /'
		failed=1
	fi
fi

rm -rf "${tmp}"
exit "${failed}"
