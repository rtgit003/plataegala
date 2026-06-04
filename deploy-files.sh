#!/usr/bin/env bash
#
# Deploy DOAR fișierele specificate pe demo (nu sincronizează toată tema).
# Folosește când ai modificări pe server pe alte fișiere și nu vrei să le suprascrii.
#
# Usage:
#   ./deploy-files.sh                 # dry-run, doar arată ce ar transfera
#   ./deploy-files.sh --go            # execută transferul real + chmod 644
#
# Editează lista FILES de mai jos cu fișierele pe care vrei să le transferi.

set -euo pipefail

MODE="${1:-dry}"

# Fișiere relative la /Users/sergiupascaru/Dropbox/MAMP/htdocs/plataegala.md/
FILES=(
  "wp-content/themes/plataegala-egov/inc/salary-calculator-shortcode.php"
  "wp-content/themes/plataegala-egov/assets/js/salary-calculator.js"
  "wp-content/themes/plataegala-egov/sass/templates/_salary-calculator.scss"
  "wp-content/themes/plataegala-egov/assets/css/main.min.css"
)

# Folder root al temei pe server
REMOTE_BASE="public_html/demo/plataegala/wp-content/themes/plataegala"

# Mapare locală → remotă: înlocuim "wp-content/themes/plataegala-egov/" → "$REMOTE_BASE/"
remote_path_for() {
  local local_path="$1"
  echo "${local_path/wp-content\/themes\/plataegala-egov\//$REMOTE_BASE/}"
}

if [[ "$MODE" == "--go" ]]; then
  echo "→ Transfer REAL al fișierelor specificate..."
  for f in "${FILES[@]}"; do
    remote=$(remote_path_for "$f")
    echo "  $f → $remote"
    scp -q "$f" "plataegala:$remote"
  done

  # Chmod 644 doar pe fișierele transferate
  echo "→ Fix permisiuni 644 pe server..."
  REMOTE_FILES_LIST=""
  for f in "${FILES[@]}"; do
    REMOTE_FILES_LIST="$REMOTE_FILES_LIST $(remote_path_for "$f")"
  done
  ssh plataegala "chmod 644 $REMOTE_FILES_LIST"

  echo "✔ Done."
else
  echo "→ DRY-RUN. Următoarele fișiere AR FI transferate (./deploy-files.sh --go pentru real):"
  for f in "${FILES[@]}"; do
    remote=$(remote_path_for "$f")
    if [[ -f "$f" ]]; then
      echo "  ✓ $f → $remote"
    else
      echo "  ✗ $f (LIPSEȘTE local!)"
    fi
  done
  echo ""
  echo "Notă: alte fișiere de pe server NU sunt afectate."
fi
