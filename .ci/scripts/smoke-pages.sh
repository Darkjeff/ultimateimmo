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
# and the server log above already hold the PHP warnings.
if [ -n "${DOLIBARR_DOCUMENTS_ROOT:-}" ] && [ -f "${dolibarr_log}" ]; then
	loglines=$(grep -aE ' (ERR|WARN) ' "${dolibarr_log}" | grep -aE 'ultimateimmo' || true)
	if [ -n "${loglines}" ]; then
		echo "ERROR: dolibarr.log holds an ERR/WARN entry of the module"
		printf '%s\n' "${loglines}" | head -30 | cut -c1-300
		failed=1
	fi
fi

rm -rf "${tmp}"
exit "${failed}"
