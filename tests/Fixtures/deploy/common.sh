# Shared by the fakes of the system commands, see tests/DeploySandbox.php.
# shellcheck shell=bash

site=$DEPLOY_SANDBOX/site
state=$DEPLOY_SANDBOX/state

record() { printf '%s\n' "$*" >>"$state/calls"; }

# A trouble is a file with the revision it is meant for.
trouble() { [ -f "$state/trouble/$1" ] && [ "$(cat "$state/trouble/$1")" = "$2" ]; }

# Lets a test act while the script waits for this command.
pause_if_asked() {
    if [ -f "$state/pause/$1" ]; then
        touch "$state/paused"
        while [ -f "$state/pause/$1" ]; do sleep 0.02; done
    fi
}

process_directory() { readlink "/proc/$(cat "$state/$1.pid" 2>/dev/null)/cwd"; }

stop_process() {
    [ -f "$state/$1.pid" ] || return 1
    # A process started while the script was leaving ignores the softer signals.
    kill -KILL "$(cat "$state/$1.pid")" 2>/dev/null
    rm -f "$state/$1.pid"
}

# The process belongs to systemd or supervisor, so it inherits nothing from the script.
start_process() {
    cd "$site/current" || return 1
    (
        for descriptor in /proc/self/fd/*; do
            descriptor=${descriptor##*/}
            [ "$descriptor" -le 2 ] || eval "exec $descriptor>&-"
        done
        exec sleep 300 >/dev/null 2>&1
    ) &
    echo $! >"$state/$1.pid"
}
