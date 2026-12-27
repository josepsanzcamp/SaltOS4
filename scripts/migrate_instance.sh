#!/bin/bash

#  ____        _ _    ___  ____  _  _
# / ___|  __ _| | |_ / _ \/ ___|| || |
# \___ \ / _` | | __| | | \___ \| || |_
#  ___) | (_| | | |_| |_| |___) |__   _|
# |____/ \__,_|_|\__|\___/|____/   |_|
#
# SaltOS: Framework to develop Rich Internet Applications
# Copyright (c) 2007-2026 Josep Sanz Campderrós
# SPDX-License-Identifier: MIT
# Licensed under the MIT License.
# See the LICENSE file in the project root for full license information.

# Migrate an instance created by an old make_instance.sh to the current layout,
# the old instances publish the web directory, with the full api and apps
# directories in the oldest ones, the current layout only publishes the public
# directory, with the index.php of the api and the public files of the web and
# the apps, and the web directory is a link to the sources, the api, apps and
# data are not modified, after the migration, the web server must publish the
# public directory of the instance instead of the web directory
#
# Usage: cd instance; bash ../scripts/migrate_instance.sh
#
# To migrate all the instances of the demos, where each instance is a directory
# with a hash of 32 chars, execute the follow command in the private directory:
#
# for i in ????????????????????????????????; do (cd $i; bash ../scripts/migrate_instance.sh); done

for i in web api apps data; do
    if [ ! -d $i ]; then
        echo "Error: $i not found, this script must be executed inside an instance"
        exit 1
    fi
done
if [ ! -L web ] && [ -n "$(find web -type f)" ]; then
    echo "Error: web contains files that are not links in $(pwd), this is not an instance"
    exit 1
fi
if [ -d public ] && [ -n "$(find public -type f)" ]; then
    echo "Error: public contains files that are not links in $(pwd), this is not an instance"
    exit 1
fi

# The old instances have a link to the removed .htaccess of the code
if [ -L .htaccess ]; then
    rm -f .htaccess
fi

# The public directory only contains links, it is created again from scratch
rm -rf public
mkdir public
cd public
for i in ../../code/public/*; do
    ln -s $i
done
rm -f api apps
mkdir api
ln -s ../../api/index.php api/index.php
mkdir apps
cd apps
for i in ../../../code/public/apps/*; do
    ln -s $i
done
cd ..
cd ..

# The web directory is replaced by a link to the sources, that are not published
rm -rf web
ln -s ../code/web

# Minimum security links
ln -sf ../../code/api/.htaccess api/.htaccess
ln -sf ../../code/apps/.htaccess apps/.htaccess
ln -sf ../../code/data/.htaccess data/.htaccess
