#!/usr/bin/env bash

# This script is for creating branches for each PHP version.
# 1. Start installfiles.sh
# 2. Comit and push the "master" branch
# 3. Start installbranches.sh
# 4. Create Pull Request for every branch (Ver.8.1-PHP8.1, Ver.8.1-PHP8.2, Ver.8.1-PHP8.3, Ver.8.1-PHP8.4)
# 5. Start installtags.sh

distDocDir=$(cd $(dirname "$0"); pwd)
seedComposer="${distDocDir}/composer-seed/composer-"
versions="8.1,8.2,8.3,8.4,8.5,8.6"
composerVers="2.11.3,2.11.3,2.11.3,2.11.3,2.11.3,2.11.3"

if [ $# -gt 0 ]; then
  targetVer="$1"
  IFS=',' read -ra allVersionArray <<< "$versions"
  IFS=',' read -ra allComposerArray <<< "$composerVers"
  filteredVersions=""
  filteredComposerVers=""
  for i in "${!allVersionArray[@]}"; do
    if [ "${allVersionArray[$i]}" = "${targetVer}" ]; then
      filteredVersions="${allVersionArray[$i]}"
      filteredComposerVers="${allComposerArray[$i]}"
      break
    fi
  done
  if [ -z "${filteredVersions}" ]; then
    echo "Error: PHP version '${targetVer}' is not supported." >&2
    echo "Supported versions: ${versions}" >&2
    exit 1
  fi
  versions="${filteredVersions}"
  composerVers="${filteredComposerVers}"
fi

originalPath=$(dirname "${distDocDir}")
cd "${originalPath}"

# rm -rf vendor node_modules

echo "******************************************************"
echo "Target Directory: $(pwd)"
echo "******************************************************"
#composer update
pnpm clean --lockfile
npm_config_prefer_online=true pnpm install --lockfile-only
pnpm install --frozen-lockfile
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
export PATH="$SCRIPT_DIR/../vendor/bin:$PATH"
if [ -e package-lock.json ]; then
  rm package-lock.json
fi

php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"

IFS=',' read -ra cvArray <<< "$composerVers"
IFS=',' read -ra versionArray <<< "$versions"
COUNT=0
for ver in "${versionArray[@]}"; do
  echo "******************************************************"
  echo "Setup for PHP: ${ver}"
  echo "******************************************************"
  brew unlink php
  brew link "php@${ver}"

  rm composer.json composer.lock

  echo "Setup composer ver.${cvArray[${COUNT}]}"
  php composer-setup.php --version=${cvArray[${COUNT}]}

  cp -f "${seedComposer}${ver}.json" "${originalPath}/composer.json"
  php composer.phar update --no-scripts --no-plugins --no-interaction
  cp -f "composer.lock" "${seedComposer}${ver}.lock"
  ((COUNT++))
done
rm composer.phar composer-setup.php

cd spec/run
echo "******************************************************"
echo "Target Directory: $(pwd)"
echo "******************************************************"
#../../node_modules/.bin/pnpm install --frozen-lockfile
pnpm clean --lockfile
npm_config_prefer_online=true pnpm install --lockfile-only

cd ../run_v8
echo "******************************************************"
echo "Target Directory: $(pwd)"
echo "******************************************************"
#../../node_modules/.bin/pnpm install --frozen-lockfile
pnpm clean --lockfile
npm_config_prefer_online=true pnpm install --lockfile-only

cd ../run-safari
echo "******************************************************"
echo "Target Directory: $(pwd)"
echo "******************************************************"
#../../node_modules/.bin/pnpm install --frozen-lockfile
pnpm clean --lockfile
npm_config_prefer_online=true pnpm install --lockfile-only

echo "******************************************************"
echo "Copy the '__Did_you_run_composer_update.txt' file."
echo "******************************************************"
cd "${originalPath}"
if [ ! -e '__Did_you_run_composer_update.txt' ]; then
  cp 'dist-docs/__Did_you_run_composer_update.txt' .
fi

# brew unlink php@7.4
# brew link php
