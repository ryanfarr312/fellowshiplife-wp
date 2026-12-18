#!/usr/bin/env bash
# Deactivates production-only plugins on the LOCAL copy (every subsite + network).
# Safe to re-run after each fresh database import.
cd "$(dirname "$0")"
PLUGINS="nitropack wp-super-cache wordfence gravityformssendgrid gravityformszapier gravityformswebhooks leadin clickcease-click-fraud-protection"
./wp plugin deactivate $PLUGINS --network --skip-plugins --skip-themes 2>&1 | grep -vE "Container|uninitialized|isn't active"
for url in $(./wp site list --field=url --deleted=0 --skip-plugins --skip-themes 2>/dev/null); do
  ./wp plugin deactivate $PLUGINS --url="$url" --skip-plugins --skip-themes 2>&1 | grep -vE "Container|uninitialized|isn't active|Warning: Plugin"
done

# Clear Divi's per-post style caches copied from production. Stale entries make Divi
# skip generating module CSS (e.g. the header logo loses its 260px width).
for t in $(./db -N -e "SHOW TABLES LIKE '%\_postmeta'"); do
  ./db -e "DELETE FROM \`$t\` WHERE meta_key IN ('_et_builder_module_features_cache','_et_dynamic_cached_shortcodes','_et_dynamic_cached_attributes');"
done
rm -rf public_html/wp-content/et-cache/*
echo "Divi caches cleared."
