#!/usr/bin/env bash
# Copies the project from the server to this computer (server -> local).
#
# Usage: script/sync-remote-to-local.sh [--dry-run]
#
# The connection settings are in script/sync.local.conf, which git ignores.
# Copy script/sync.local.conf.dist to create it.
#
# Local work is kept: a local file that is newer than the server file is not
# replaced, and no local file is deleted. Before rsync replaces a local file,
# it copies the file to var/sync-backup/<date>/. The EXCLUDES list below
# protects the local git repository, IDE settings and secrets.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CONFIG_FILE="$SCRIPT_DIR/sync.local.conf"

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

log() { echo -e "${BLUE}[$(date '+%Y-%m-%d %H:%M:%S')]${NC} $1"; }
success() { echo -e "${GREEN}[✓]${NC} $1"; }
error() { echo -e "${RED}[✗]${NC} $1" >&2; }
warning() { echo -e "${YELLOW}[!]${NC} $1"; }

DRY_RUN=false
for arg in "$@"; do
    case "$arg" in
        -n|--dry-run) DRY_RUN=true ;;
        -h|--help) sed -n '2,12p' "${BASH_SOURCE[0]}"; exit 0 ;;
        *) error "Option inconnue : $arg"; exit 1 ;;
    esac
done

if [[ ! -f "$CONFIG_FILE" ]]; then
    error "Fichier $CONFIG_FILE introuvable."
    error "Copiez script/sync.local.conf.dist vers script/sync.local.conf et remplissez-le."
    exit 1
fi
# shellcheck source=sync.local.conf.dist
source "$CONFIG_FILE"

: "${SSH_USER:?SSH_USER manque dans $CONFIG_FILE}"
: "${SSH_HOST:?SSH_HOST manque dans $CONFIG_FILE}"
: "${REMOTE_DIR:?REMOTE_DIR manque dans $CONFIG_FILE}"
LOCAL_DIR="${LOCAL_DIR:-$(dirname "$SCRIPT_DIR")}"
SSH_PASSWORD_FILE="${SSH_PASSWORD_FILE:-}"

# Paths are relative to the project root. Excluded paths are never copied
# and never deleted.
EXCLUDES=(
    --exclude=/.git/
    --exclude=/.idea/
    --exclude=/.claude/
    --exclude=/.scannerwork/
    --exclude=/.phpunit.cache/
    # The server .env files hold production values, which must not replace
    # the local ones.
    --exclude=/.env*
    --exclude=/var/
    # The backups of the database stay on the server (app:backup-database).
    --exclude=/files/
    # The sync scripts and their settings exist only on the local computer.
    --exclude=/script/sync-*.sh
    --exclude=/script/sync.local.conf*
)

SSH_OPTIONS=(-o StrictHostKeyChecking=accept-new -o ConnectTimeout=10)

# With SSH_PASSWORD_FILE, sshpass reads the password from the file (-f), so the
# password does not appear in the process list. Without it, ssh uses the SSH key.
if [[ -n "$SSH_PASSWORD_FILE" ]]; then
    if [[ ! -f "$SSH_PASSWORD_FILE" ]]; then
        error "Fichier de mot de passe introuvable : $SSH_PASSWORD_FILE"
        exit 1
    fi
    SSH_PREFIX=(sshpass -f "$SSH_PASSWORD_FILE")
    REQUIRED_TOOLS=(rsync ssh sshpass)
else
    SSH_PREFIX=()
    REQUIRED_TOOLS=(rsync ssh)
fi

# OpenSSH 9.9+ prints this notice when the server offers no post-quantum key
# exchange. The shared host cannot change it, so the notice is hidden.
filter_pq_warning() {
    grep -Ev '^\*\* (WARNING: connection is not using a post-quantum key exchange algorithm\.|This session may be vulnerable to "store now, decrypt later" attacks\.|The server may need to be upgraded\. See https://openssh\.com/pq\.html)$' || true
}

remote() {
    "${SSH_PREFIX[@]}" ssh "${SSH_OPTIONS[@]}" "$SSH_USER@$SSH_HOST" "$@" 2> >(filter_pq_warning >&2)
}

echo "================================================"
echo " Synchronisation serveur → local"
echo "================================================"

for cmd in "${REQUIRED_TOOLS[@]}"; do
    if ! command -v "$cmd" &>/dev/null; then
        error "$cmd n'est pas installé."
        exit 1
    fi
done
success "Outils requis présents."

# Protects against a wrong LOCAL_DIR: rsync would overwrite any other folder.
if [[ ! -d "$LOCAL_DIR/.git" ]]; then
    error "$LOCAL_DIR n'est pas un dépôt git. Arrêt pour ne rien supprimer par erreur."
    exit 1
fi

log "Vérification de la connexion SSH..."
if [[ "$(remote "[ -d '$REMOTE_DIR' ] && echo EXISTS")" != "EXISTS" ]]; then
    error "Connexion impossible, ou le dossier distant $REMOTE_DIR n'existe pas."
    exit 1
fi
success "Connexion réussie et dossier distant trouvé."

# --update: skip the files that are newer on the local computer.
# --backup-dir is relative to LOCAL_DIR. var/ is excluded, so the sync never
# overwrites the backups.
BACKUP_DIR="var/sync-backup/$(date '+%Y-%m-%d_%H-%M-%S')"
RSYNC_OPTIONS=(-avz --update --backup --backup-dir="$BACKUP_DIR" --progress)
if $DRY_RUN; then
    RSYNC_OPTIONS+=(--dry-run --itemize-changes)
    warning "Mode simulation : aucun fichier ne sera modifié."
fi

log "Synchronisation : $SSH_HOST:$REMOTE_DIR → $LOCAL_DIR"
if "${SSH_PREFIX[@]}" rsync "${RSYNC_OPTIONS[@]}" "${EXCLUDES[@]}" \
    -e "ssh ${SSH_OPTIONS[*]}" \
    "$SSH_USER@$SSH_HOST:${REMOTE_DIR%/}/" "${LOCAL_DIR%/}/" \
    2> >(filter_pq_warning >&2); then
    success "Synchronisation terminée."
else
    error "Échec de la synchronisation."
    exit 1
fi
