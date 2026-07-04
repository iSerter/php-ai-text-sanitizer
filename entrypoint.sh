#!/bin/sh
set -e

ARGS=""

# --- Mode flags ---
if [ "${INPUT_DETECT}" = "true" ]; then
    ARGS="$ARGS --detect"
fi

if [ "${INPUT_JSON}" = "true" ]; then
    ARGS="$ARGS --json"
fi

# --- On-by-default removals: pass --no-<flag> when input is false ---
for opt in \
    remove_zero_width \
    remove_bidi \
    remove_invisible_math \
    remove_variation_selectors \
    remove_tag_chars \
    remove_format_chars \
    remove_braille_blank \
    strip_control \
    normalize_spaces \
    normalize_line_separators
do
    varname="INPUT_$(echo "$opt" | tr '[:lower:]' '[:upper:]')"
    eval "val=\$$varname"
    if [ "$val" = "false" ]; then
        flag=$(echo "$opt" | tr '_' '-')
        ARGS="$ARGS --no-$flag"
    fi
done

# --- Off-by-default normalizations: pass --<flag> when input is true ---
for opt in \
    normalize_smart_quotes \
    normalize_dashes \
    normalize_ellipsis \
    collapse_whitespace \
    trim
do
    varname="INPUT_$(echo "$opt" | tr '[:lower:]' '[:upper:]')"
    eval "val=\$$varname"
    if [ "$val" = "true" ]; then
        flag=$(echo "$opt" | tr '_' '-')
        ARGS="$ARGS --$flag"
    fi
done

# --- Run sanitize ---
if [ -n "${INPUT_TEXT}" ]; then
    OUTPUT=$(printf '%s' "${INPUT_TEXT}" | php /app/bin/sanitize $ARGS 2>&1; echo "EXIT_CODE=$?")

    # Split output and exit code
    TEXT=$(printf '%s' "$OUTPUT" | sed '$d')
    EXIT_CODE=$(printf '%s' "$OUTPUT" | tail -1 | sed 's/EXIT_CODE=//')
else
    # No text input — tool reads from STDIN in the workflow step
    OUTPUT=$(php /app/bin/sanitize $ARGS 2>&1; echo "EXIT_CODE=$?")

    TEXT=$(printf '%s' "$OUTPUT" | sed '$d')
    EXIT_CODE=$(printf '%s' "$OUTPUT" | tail -1 | sed 's/EXIT_CODE=//')
fi

# --- Set outputs ---
echo "text=$(printf '%s' "$TEXT" | head -c 1000000)" >> "${GITHUB_OUTPUT}"

if [ "${EXIT_CODE}" = "0" ]; then
    echo "is_clean=true" >> "${GITHUB_OUTPUT}"
else
    echo "is_clean=false" >> "${GITHUB_OUTPUT}"
fi

# --- Print text to stdout for the workflow log ---
printf '%s\n' "$TEXT"

exit "${EXIT_CODE}"
