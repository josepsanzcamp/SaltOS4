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

# The sources of the web, not published, the api reads the licenses and the fonts of its libraries
ln -s ../code/web

mkdir api
cd api
for i in ../../code/api/.htaccess ../../code/api/*; do
    ln -s $i
done
for i in apps data; do
    rm -f $i
    ln -s ../$i
done
cd ..

mkdir apps
cd apps
for i in ../../code/apps/.htaccess ../../code/apps/*; do
    ln -s $i
done
cd ..

mkdir data
cd data
ln -s ../../code/data/.htaccess
for i in cache cron files inbox logs outbox temp trash upload; do
	mkdir $i
	chmod 777 $i
done
cd ..
