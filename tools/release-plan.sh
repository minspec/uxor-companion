#!/usr/bin/env bash
#
# What .github/workflows/release.yml tags and publishes for each version of CHANGELOG.md.
# Version X.Y.Z (`## [X.Y.Z]`) is tagged `X.Y.Z` on the first commit of <ref>'s first-parent history
# that adds the heading. Its notes are its section of CHANGELOG.md at that commit. An existing tag,
# lightweight or annotated, must point at that commit: a tag pointing elsewhere is refused.
#
# Usage: tools/release-plan.sh [--dry-run] [--ref <rev>] [--notes-dir <dir>] [--expect <version>] [<version>...]

set -euo pipefail

dry_run=false ref=HEAD notes_dir='' expect=''
versions=()
while [ $# -gt 0 ]; do
    case "$1" in
        --dry-run) dry_run=true ;;
        --ref) ref="$2"; shift ;;
        --notes-dir) notes_dir="$2"; shift ;;
        --expect) expect="$2"; shift ;;
        -*)
            echo "usage: $0 [--dry-run] [--ref <rev>] [--notes-dir <dir>] [--expect <version>] [<version>...]" >&2
            exit 2
            ;;
        *) versions+=("$1") ;;
    esac
    shift
done

error() {
    if [ "${GITHUB_ACTIONS:-}" = true ]; then echo "::error::$1" >&2; else echo "error: $1" >&2; fi
}

ref=$(git rev-parse --verify -q "$ref^{commit}") || { error "no commit $ref"; exit 2; }
if [ -n "$expect" ] && ! [[ $expect =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    error "--expect $expect: a version is X.Y.Z"
    exit 2
fi
if [ -n "$expect" ] && ! git cat-file -e "$ref:CHANGELOG.md" 2> /dev/null; then
    error "$expect: there is no CHANGELOG.md at $ref, so no version can be planned"
    exit 1
fi
if [ ${#versions[@]} -eq 0 ] && git cat-file -e "$ref:CHANGELOG.md" 2> /dev/null; then
    mapfile -t versions < <(git show "$ref:CHANGELOG.md" | sed -nE 's/^## \[([0-9]+\.[0-9]+\.[0-9]+)\].*/\1/p')
fi
[ -z "$notes_dir" ] || mkdir -p "$notes_dir"

notes() {
    git show "$2:CHANGELOG.md" \
        | awk -v h="## [$1]" 'done { next } index($0, h) == 1 { on = 1; next }
            on && (/^## \[/ || /^\[[^]]+\]: /) { done = 1; next } on'
}

refused=0
first='' first_commit='' first_state=''
for version in "${versions[@]}"; do
    commit=$(git log "$ref" --first-parent --diff-merges=first-parent --no-patch --reverse --format=%H \
        -S"## [$version]" -- CHANGELOG.md | sed -n 1p)

    tag_state='no' tagged=
    if git rev-parse -q --verify "refs/tags/$version" > /dev/null; then
        kind=$(git cat-file -t "refs/tags/$version")
        if [ "$kind" = tag ]; then kind=annotated; else kind=lightweight; fi
        tagged=$(git rev-parse -q --verify "refs/tags/$version^{commit}" || echo 'no commit')
        tag_state="yes, $kind, at $tagged"
    fi

    if [ -z "$commit" ]; then
        state=refused
        decision="refused: no commit of $ref's first-parent history adds the heading of $version"
    elif [ -z "$tagged" ]; then
        state=untagged
        decision="check the consumer install of $commit, tag it $version, publish the release"
    elif [ "$tagged" = "$commit" ]; then
        state=tagged
        decision="the tag is right: publish the release (no install check: only an untagged version gets one)"
    else
        state=refused
        decision="refused: tag $version points at $tagged, not at $commit, the commit that adds its heading"
    fi
    if [ "$state" = refused ]; then
        error "$version: ${decision#refused: }"
        refused=1
    fi
    if [ -z "$first" ]; then
        first=$version first_commit=$commit first_state=$state
    fi

    if $dry_run; then
        echo "tag:            $version"
        if [ -n "$commit" ]; then
            echo "commit:         $commit $(git log -1 --format=%s "$commit")"
        else
            echo "commit:         none"
        fi
        echo "tag exists:     $tag_state"
        echo "decision:       $decision"
        if [ -n "$commit" ]; then
            echo "notes (CHANGELOG.md at ${commit:0:12}):"
            notes "$version" "$commit" | sed 's/^/    /'
        fi
        echo
    else
        echo "$version ${commit:-none} $state"
    fi
    if [ -n "$notes_dir" ] && [ -n "$commit" ]; then
        notes "$version" "$commit" > "$notes_dir/$version.md"
    fi
done

if [ -n "$expect" ]; then
    if [ "$first" != "$expect" ]; then
        error "expected $expect, but the first version CHANGELOG.md at ${ref:0:12} plans is ${first:-none}"
        refused=1
    elif [ "$first_state" = tagged ]; then
        error "$expect is already tagged: a release pull request plans a version not yet released"
        refused=1
    elif [ "$first_state" != untagged ]; then
        error "$expect is refused (see above): a release pull request plans an untagged version"
        refused=1
    elif [ "$first_commit" != "$ref" ]; then
        error "$expect's heading is added by ${first_commit:0:12}, not by the --ref commit ${ref:0:12}"
        refused=1
    else
        section=$(notes "$expect" "$first_commit")
        if ! [[ $section =~ [^[:space:]] ]]; then
            error "$expect has no notes: its section of CHANGELOG.md at ${first_commit:0:12} is empty"
            refused=1
        fi
    fi
fi
exit "$refused"
