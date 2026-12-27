#!/usr/bin/env bash
#
# Deploy gmcard.ru: nginx in front of Octane (RoadRunner) on PHP 8.5.
#
# Installed on the server as /usr/local/bin/deploy-gmcard.sh (root:root 0755).
# This file is the canonical copy, but CI does not install it: after changing
# it, copy it to the server by hand. "check" prints the hash of the installed
# copy.
#
# The CI key is bound to this script by a forced command in authorized_keys, so
# CI cannot pass arguments. .github/workflows/deploy.yml sends one line on stdin
#
#   gmcard-deploy/2 <full SHA of the tested commit>
#
# and expects "gmcard-deploy/2 deployed <the same SHA>" back. Change the number
# together with the format, here, in the workflow and in the repository variable
# DEPLOY_PROTOCOL.
#
# Commands for the operator, not available to CI:
#   check      show the installed version, the live release and its state,
#              change nothing
#   rollback   return to the previous verified release, the database stays
#              and the release that was live is not returned to again
#   init       move from the single checkout to the layout below, once
#   init-undo  return to the single checkout, while it is the active release
#
# Layout:
#   current          link to the active release, replaced by one rename
#   releases/<name>  code of one commit with its vendor and public/build
#                      REVISION  SHA of the commit
#                      VERIFIED  exists if the release has passed all checks
#                      ASSETS    files of its own build, without the carried ones
#   shared           .env, rr and storage, linked into every release
#   repository.git   copy of main
#
# Migrations run before the switch, while the previous release serves requests,
# and are never rolled back. They have to be compatible with that release: add
# in one release, drop in a later one.
#
# The CI log is public. It gets the steps only, the output of the commands stays
# in LOGS on the server. The lock is there as well, where only root can take it.
#
set -euo pipefail

readonly PROTOCOL=gmcard-deploy/2
readonly SITE_USER=site_gmcard
readonly WEB_USER=www-data
readonly BASE=/srv/legacy-sites/gmcard
readonly PHP=/usr/bin/php8.5
readonly COMPOSER=/usr/local/bin/composer
readonly SERVICE=octane-gmcard.service
readonly QUEUE=queue-gmcard:queue-gmcard_00
readonly ORIGIN=https://github.com/semelyanov86/gmcard.git
readonly URL=https://gmcard.ru/
readonly LOGS=/var/log/gmcard-deploy
# Every page of the site contains it, an empty one does not.
readonly PAGE_MARKER='<script data-page="app" type="application/json">{"component":"'
readonly KEEP_RELEASES=5
readonly SITE_ATTEMPTS=10
# A job may take 75 seconds, the worker leaves after it.
readonly QUEUE_ATTEMPTS=35
readonly PAUSE=3

SELF=$(realpath "${BASH_SOURCE[0]}")
readonly SELF
readonly CURRENT=$BASE/current
readonly RELEASES=$BASE/releases
readonly SHARED=$BASE/shared
readonly REPOSITORY=$BASE/repository.git
readonly SHARED_PATHS=(.env rr storage)

# What on_exit has to clean up or to bring back.
unfinished_release=
fallback_release=
layout_is_changing=
log=
temporary=

# A process left behind by a build must not hold the lock or the connection.
as_site() { sudo -u "$SITE_USER" env HOME="$SHARED" "$@" 3>&- 9>&-; }
in_release() { as_site env -C "$1" "${@:2}"; }
repository() { as_site git --git-dir="$REPOSITORY" "$@"; }

# The client may be gone or the disk may be full: neither may stop a rollback.
say() {
    printf '%s\n' "$*" || true
    if [ -n "$log" ]; then
        printf '%s\n' "$*" >&3 || true
    fi
} 2>/dev/null

fail() {
    say "ERROR: $*"
    exit 1
}

on_exit() {
    local status=$?
    trap - EXIT
    trap '' INT TERM HUP

    if [ -n "$unfinished_release" ]; then
        as_site rm -rf -- "$unfinished_release" || true
        say "The release was not switched, the site still runs the previous one"
    fi

    if [ -n "$layout_is_changing" ]; then
        say ">>> back to the single checkout"
        if restore_checkout && check_checkout; then
            say "The single checkout is back and checked"
        else
            say "ERROR: the single checkout is not back or does not pass the checks, the server needs the operator"
        fi
    fi

    if [ -n "$fallback_release" ]; then
        say ">>> rollback to $(revision_of "$fallback_release")"
        if activate "$fallback_release"; then
            say "The previous release is active and checked"
        else
            say "ERROR: the previous release did not pass the checks, the server needs the operator"
        fi
    fi

    if [ -n "$temporary" ]; then
        rm -rf -- "$temporary"
    fi
    if [ "$status" -ne 0 ] && [ -n "$log" ]; then
        say "Failed, the details are on the server in $log"
    fi

    exit "$status"
}

# Milliseconds in UTC. Not "date +%3N": the date of Ubuntu 26.04 loses leading
# zeros, and the names of the releases would not sort by age.
timestamp() {
    local now=$EPOCHREALTIME
    TZ=UTC printf '%(%Y%m%dT%H%M%S)T%sZ' "${now%[.,]*}" "${now: -6:3}"
}

# Everything that changes the server starts here: one process at a time, a lost
# connection does not stop it, and INT, TERM or HUP lead to on_exit.
begin() {
    install -d -m 750 "$LOGS"
    log=$LOGS/$(timestamp)-$1.log
    exec 3>&1 >"$log" 2>&1 </dev/null
    trap '' PIPE
    trap on_exit EXIT
    trap 'exit 1' INT TERM HUP

    exec 9>"$LOGS/lock"
    flock -n 9 || fail "Another deploy is already running"

    find "$LOGS" -name '*.log' -mtime +90 -delete
    temporary=$(mktemp -d)
}

# The site user owns the file and could point it anywhere, so root does not read
# it, and only a SHA gets into the public log.
revision_of() {
    local revision
    revision=$(as_site head -c 41 -- "$1/REVISION") || return 1
    [[ $revision =~ ^[0-9a-f]{40}$ ]] && printf '%s\n' "$revision"
}

active_release() { readlink -e "$CURRENT"; }

octane_directory() {
    local pid
    pid=$(systemctl show --property=MainPID --value "$SERVICE")
    readlink "/proc/$pid/cwd"
}

# Names start with the time, so they sort by age.
new_release_name() { printf '%s-%s\n' "$(timestamp)" "${1:0:12}"; }

previous_verified_release() {
    local active=$1 release previous=

    for release in "$RELEASES"/*; do
        if [[ $release < $active && -f $release/VERIFIED ]]; then
            previous=$release
        fi
    done

    printf '%s' "$previous"
}

require_releases() {
    [ -L "$CURRENT" ] && [ -d "$REPOSITORY" ] ||
        fail "The server still has the single checkout, run \"deploy-gmcard.sh init\" there first"
}

require_in_main() {
    repository fetch --quiet --no-tags "$ORIGIN" +refs/heads/main:refs/heads/main
    repository merge-base --is-ancestor "$1" refs/heads/main || fail "The commit $1 is not in main of the repository"
}

# Prints the entry script of the build and fails if the manifest or a file of it
# is missing.
entry_script() {
    # shellcheck disable=SC2016
    as_site "$PHP" -r '
        $manifest = json_decode((string) @file_get_contents("$argv[1]/manifest.json"), true);
        if (! isset($manifest["resources/js/app.ts"]["file"], $manifest["resources/css/app.css"]["file"])) {
            fwrite(STDERR, "The manifest has no entry points\n");
            exit(1);
        }
        foreach ($manifest as $chunk) {
            foreach ([$chunk["file"], ...$chunk["css"] ?? [], ...$chunk["assets"] ?? []] as $file) {
                if (! is_file("$argv[1]/$file")) {
                    fwrite(STDERR, "The manifest names a missing file: $file\n");
                    exit(1);
                }
            }
        }
        echo $manifest["resources/js/app.ts"]["file"];
    ' -- "$1/public/build"
}

# Prints the reason if the site does not serve the release.
site_problem() {
    local release=$1 entry asset
    local page=$temporary/page.html file=$temporary/asset

    if [ "$(octane_directory 2>/dev/null)" != "$release" ]; then
        echo "Octane does not run from the release"
        return
    fi
    if ! curl --fail --silent --show-error --max-time 20 --output "$page" "$URL"; then
        echo "the home page does not open"
        return
    fi
    if ! grep -qF -- "$PAGE_MARKER" "$page"; then
        echo "the home page has no expected content"
        return
    fi
    if ! entry=$(entry_script "$release"); then
        echo "the build of the release is incomplete"
        return
    fi
    asset=$(grep -oE '(src|href)="[^"]+"' "$page" | cut -d'"' -f2 | grep -F "/build/$entry" | head -n 1) || true
    if [[ $asset != "$URL"* ]]; then
        echo "the home page does not use the script of the release"
        return
    fi
    if ! curl --fail --silent --show-error --max-time 20 --output "$file" "$asset" ||
        ! cmp --silent -- "$file" "$release/public/build/$entry"; then
        echo "the script of the home page does not load"
    fi
}

wait_for_site() {
    local release=$1 attempt problem

    for ((attempt = 1; attempt <= SITE_ATTEMPTS; attempt++)); do
        problem=$(site_problem "$release")
        if [ -z "$problem" ]; then
            return 0
        fi
        sleep "$PAUSE"
    done

    say "ERROR: $problem"
    return 1
}

worker_pid() {
    local status
    status=$(supervisorctl status "$QUEUE" 2>/dev/null) || true
    [[ $status =~ RUNNING[[:space:]]+pid[[:space:]]([0-9]+) ]] && printf '%s' "${BASH_REMATCH[1]}"
}

wait_for_worker() {
    local replaced=$1 attempt pid=

    for ((attempt = 1; attempt <= QUEUE_ATTEMPTS; attempt++)); do
        pid=$(worker_pid) || true
        if [ -n "$pid" ] && [ "$pid" != "$replaced" ]; then
            return 0
        fi
        sleep "$PAUSE"
    done

    if [ -n "$pid" ]; then
        say "WARNING: the queue worker is still busy with a job of the previous release and leaves after it"
        return 0
    fi

    say "ERROR: the queue worker does not run"
    return 1
}

# Called in conditions, where "set -e" does not work, so every step returns its
# failure itself.
activate() {
    local release=$1 worker

    carry_assets "$release"

    if ! as_site ln -sfn "releases/${release##*/}" "$CURRENT.new" || ! as_site mv -fT "$CURRENT.new" "$CURRENT"; then
        say "ERROR: the link to the release was not replaced"
        return 1
    fi

    # RoadRunner remembers the directory it was started in, so "reload" would
    # bring up new workers with the code of the previous release.
    if ! systemctl restart "$SERVICE"; then
        say "ERROR: Octane did not restart"
        return 1
    fi

    # After the restart, or the previous release could fill them again.
    artisan "$release" cache:clear || return 1
    artisan "$release" view:clear || return 1

    worker=$(worker_pid) || true
    artisan "$release" queue:restart || return 1

    wait_for_site "$release" || return 1
    wait_for_worker "$worker" || return 1
}

artisan() {
    if ! in_release "$1" "$PHP" artisan "$2" --no-interaction; then
        say "ERROR: artisan $2 failed"
        return 1
    fi
}

# on_exit returns to the second release if the first one does not pass.
switch_to() {
    say ">>> switch and checks"
    fallback_release=$2
    activate "$1" || exit 1
    as_site touch "$1/VERIFIED"
    fallback_release=
}

# www-data gets through a directory, but does not see its content.
let_web_pass() { as_site setfacl -m "u:$WEB_USER:--x" "$1"; }

prepare_code() {
    local release=$1 revision=$2 path

    as_site mkdir -m 750 "$release"
    let_web_pass "$release"
    repository archive --format=tar "$revision" | as_site tar -x -C "$release"
    as_site setfacl -R -m "u:$WEB_USER:rX,d:u:$WEB_USER:rX" "$release/public"
    printf '%s\n' "$revision" | as_site tee "$release/REVISION" >/dev/null

    # The storage is linked last: the installation clears the compiled views,
    # and those of the live site have to stay.
    for path in "${SHARED_PATHS[@]}"; do
        [ "$path" = storage ] || as_site ln -s "../../shared/$path" "$release/$path"
    done
}

list_assets() {
    # shellcheck disable=SC2016
    as_site bash -c 'cd "$1/public/build/assets" && find . -type f -printf "%P\n" >"$1/ASSETS"' _ "$1"
}

# An open page of another release still asks for its own files, and nginx lets the
# browser keep even a 404 for them.
carry_assets() {
    local release=$1 other

    for other in "$RELEASES"/*; do
        if [ "$other" != "$release" ] && [ -f "$other/ASSETS" ]; then
            # shellcheck disable=SC2016
            as_site bash -c '
                cd "$1/public/build/assets" &&
                    xargs -r -d "\n" cp -p --update=none -t "$2/public/build/assets" -- <"$1/ASSETS"
            ' _ "$other" "$release" || say "WARNING: the files of the pages open since $(revision_of "$other") were not copied"
        fi
    done
}

prepare_release() {
    local release=$1 revision=$2

    say ">>> code"
    prepare_code "$release" "$revision"

    say ">>> backend dependencies"
    in_release "$release" "$PHP" "$COMPOSER" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress

    say ">>> frontend"
    in_release "$release" npm ci --no-audit --no-fund
    in_release "$release" npm run build
    as_site rm -rf -- "$release/node_modules"
    entry_script "$release" >/dev/null || fail "The build is incomplete"
    list_assets "$release"

    say ">>> configuration"
    in_release "$release" "$PHP" artisan about --only=environment --json --no-interaction |
        grep -F '"environment":"production"' || fail "The release does not start with the production configuration"
    as_site rm -rf -- "$release/storage"
    as_site ln -s ../../shared/storage "$release/storage"
    as_site ln -sfn ../storage/app/public "$release/public/storage"
    # The scheduler writes it every hour, until then the last one is good.
    if [ -f "$CURRENT/public/sitemap.xml" ]; then
        as_site cp -p "$CURRENT/public/sitemap.xml" "$release/public/sitemap.xml"
    fi
}

prune_releases() {
    local active=$1 previous names name kept=0
    previous=$(previous_verified_release "$active")
    mapfile -t names < <(ls -r "$RELEASES")

    for name in "${names[@]}"; do
        kept=$((kept + 1))
        if [ "$kept" -gt "$KEEP_RELEASES" ] && [ "$RELEASES/$name" != "$active" ] && [ "$RELEASES/$name" != "$previous" ]; then
            as_site rm -rf -- "${RELEASES:?}/$name"
        fi
    done
}

read_revision() {
    local line=

    IFS= read -r -t 10 -n 100 line || true
    if [[ $line =~ ^"$PROTOCOL "([0-9a-f]{40})$ ]]; then
        requested_revision=${BASH_REMATCH[1]}
    elif [[ $line == "$PROTOCOL "* ]]; then
        requested_revision=invalid
    elif [[ $line == gmcard-deploy/* ]]; then
        requested_revision=mismatch
    fi
}

deploy() {
    local revision=$1 active active_revision release

    case $revision in
        '') fail "No revision was sent. The workflow is older than this script, which needs $PROTOCOL" ;;
        mismatch) fail "The workflow uses another protocol, this script needs $PROTOCOL" ;;
        invalid) fail "The revision is not a full SHA of a commit" ;;
    esac
    require_releases

    say ">>> revision $revision"
    require_in_main "$revision"

    active=$(active_release)
    active_revision=$(revision_of "$active")

    if [ "$revision" = "$active_revision" ]; then
        if [ ! -f "$active/VERIFIED" ]; then
            # The previous run was killed after the switch.
            switch_to "$active" "$(previous_verified_release "$active")"
        elif [ -n "$(site_problem "$active")" ] || [ -z "$(worker_pid)" ]; then
            switch_to "$active" ''
        else
            say "The commit is already live"
        fi
    else
        repository merge-base --is-ancestor "$active_revision" "$revision" ||
            fail "The live release $active_revision is newer. To return to an older one run \"deploy-gmcard.sh rollback\" on the server"

        release=$RELEASES/$(new_release_name "$revision")
        unfinished_release=$release
        prepare_release "$release" "$revision"

        say ">>> migrations"
        in_release "$release" "$PHP" artisan migrate --force --step --no-interaction

        if [ ! -f "$active/VERIFIED" ]; then
            active=$(previous_verified_release "$active")
        fi
        unfinished_release=
        switch_to "$release" "$active"
        prune_releases "$release" || say "WARNING: the old releases were not removed"
    fi

    say "$PROTOCOL deployed $revision"
}

rollback() {
    local active previous fallback=
    require_releases

    active=$(active_release)
    previous=$(previous_verified_release "$active")
    [ -n "$previous" ] || fail "There is no earlier verified release"

    say ">>> rollback from $(revision_of "$active") to $(revision_of "$previous")"
    [ ! -f "$active/VERIFIED" ] || fallback=$active
    switch_to "$previous" "$fallback"
    as_site rm -f "$active/VERIFIED"
    say "rolled back to $(revision_of "$previous")"
}

stop_processes() {
    # It may be stopped already, which supervisorctl may report as a failure.
    supervisorctl stop "$QUEUE" || [ -z "$(worker_pid)" ] || return 1
    systemctl stop "$SERVICE" || return 1
}

start_processes() {
    systemctl start "$SERVICE" || return 1
    supervisorctl start "$QUEUE" || [ -n "$(worker_pid)" ] || return 1
}

is_single_checkout() {
    local path
    for path in "$CURRENT" "${SHARED_PATHS[@]/#/$CURRENT/}"; do
        [ -e "$path" ] && [ ! -L "$path" ] || return 1
    done
}

init() {
    local revision release path problem

    is_single_checkout || fail "$CURRENT is not a single checkout with ${SHARED_PATHS[*]} inside"
    for path in "${SHARED_PATHS[@]}"; do
        [ ! -e "$SHARED/$path" ] || fail "$SHARED/$path already exists"
    done
    [ -z "$(as_site git -C "$CURRENT" status --porcelain)" ] || fail "The checkout has local changes"
    revision=$(as_site git -C "$CURRENT" rev-parse HEAD)
    problem=$(site_problem "$CURRENT")
    [ -z "$problem" ] || fail "The site does not pass the checks before the move: $problem"

    say ">>> copy of the repository"
    [ -d "$REPOSITORY" ] || as_site git init --quiet --bare "$REPOSITORY"
    require_in_main "$revision"

    say ">>> directories"
    as_site mkdir -p -m 750 "$RELEASES" "$SHARED"
    let_web_pass "$RELEASES"
    let_web_pass "$SHARED"
    release=$RELEASES/$(new_release_name "$revision")

    say ">>> move, the site is down"
    layout_is_changing=yes
    printf '%s\n' "$revision" | as_site tee "$CURRENT/REVISION" >/dev/null
    list_assets "$CURRENT"
    stop_processes
    # The checkout goes first, so cron finds no site to run in until the end.
    as_site mv -T "$CURRENT" "$release"
    for path in "${SHARED_PATHS[@]}"; do
        as_site mv -T "$release/$path" "$SHARED/$path"
        as_site ln -sT "../../shared/$path" "$release/$path"
    done
    as_site ln -sT "releases/${release##*/}" "$CURRENT"
    start_processes

    say ">>> checks"
    wait_for_site "$release"
    wait_for_worker ''
    as_site touch "$release/VERIFIED"
    layout_is_changing=

    say "releases are ready, live $revision"
}

checkout_release() {
    local git
    for git in "$RELEASES"/*/.git; do
        if [ -d "$git" ]; then
            printf '%s' "${git%/.git}"
        fi
    done
}

# Continues from any point where init has stopped. Called in a condition as well.
restore_checkout() {
    local path checkout
    checkout=$(checkout_release)

    stop_processes || return 1
    if [ -n "$checkout" ]; then
        as_site rm -f "$CURRENT" || return 1
        as_site mv -T "$checkout" "$CURRENT" || return 1
    fi
    for path in "${SHARED_PATHS[@]}"; do
        if [ -e "$SHARED/$path" ]; then
            if [ -e "$CURRENT/$path" ] && [ ! -L "$CURRENT/$path" ]; then
                say "ERROR: both $SHARED/$path and $CURRENT/$path exist"
                return 1
            fi
            as_site rm -f "$CURRENT/$path" || return 1
            as_site mv -T "$SHARED/$path" "$CURRENT/$path" || return 1
        fi
    done
    as_site rm -f "$CURRENT/REVISION" "$CURRENT/VERIFIED" "$CURRENT/ASSETS" || return 1
    start_processes || return 1
}

check_checkout() { wait_for_site "$CURRENT" && wait_for_worker ''; }

init_undo() {
    if [ -L "$CURRENT" ] && [ "$(active_release)" != "$(checkout_release)" ]; then
        fail "The live release is not the former checkout, there is nothing to undo"
    fi
    if is_single_checkout; then
        fail "The server has the single checkout, there is nothing to undo"
    fi

    say ">>> back to the single checkout, the site is down"
    trap '' INT TERM HUP
    restore_checkout || fail "The single checkout is not back, the server needs the operator"
    check_checkout || fail "The single checkout is back, but does not pass the checks"
    say "single checkout is back"
}

check() {
    local release problem
    temporary=$(mktemp -d)
    trap 'rm -rf -- "$temporary"' EXIT

    echo "script:   $PROTOCOL, sha256 $(sha256sum "$SELF" | cut -d' ' -f1)"
    if [ -L "$CURRENT" ]; then
        release=$(octane_directory) || release=
        echo "release:  $(active_release)"
        echo "live:     $(revision_of "$release" 2>/dev/null || echo unknown)"
        echo "previous: $(revision_of "$(previous_verified_release "$(active_release)")" 2>/dev/null || echo none)"
    else
        release=$CURRENT
        echo "release:  single checkout, run init"
        echo "live:     $(as_site git -C "$CURRENT" rev-parse HEAD)"
    fi
    echo "origin:   $(as_site git ls-remote "$ORIGIN" refs/heads/main | cut -f1)"
    echo "octane:   $(systemctl is-active "$SERVICE" || true)"
    echo "queue:    $(supervisorctl status "$QUEUE" | tr -s ' ' || true)"
    problem=$(site_problem "$release" 2>/dev/null)
    echo "site:     ${problem:-ok}"
}

# The home directory of root is closed for the site user.
cd "$BASE"

case "${1:-}" in
    '')
        requested_revision=
        read_revision
        begin deploy
        deploy "$requested_revision"
        ;;
    check) check ;;
    rollback) begin rollback; rollback ;;
    init) begin init; init ;;
    init-undo) begin init-undo; init_undo ;;
    *)
        echo "Usage: deploy-gmcard.sh [check|rollback|init|init-undo]" >&2
        exit 2
        ;;
esac
