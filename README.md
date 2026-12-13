# UNESCO OER DC Portal

## System Requirements
* Docker
* Linux OS (or WSL on Windows)

## Services
* `cms`: CMS service, i.e. Drupal service (debian + apache)
* `db`: Database service, i.e. mySQL
* `dbadmin`: Database GUI admin, i.e. phpMyAdmin (in `development` environment only)
* `email`: Dummy email server, i.e. mailhog (in `development` environment only)

## Installation
```
bash run.sh --build
bash run.sh --start
bash run.sh --enter
bash drupal.sh --install
```

## Usage

### Build images

```
$ bash run.sh --build
```
You can build images separately by providing service name, e.g. to build `cms` only, run:
```
$ bash run.sh --build cms
```

PHP/Drupal packages are installed from `services/cms/composer.json` + `services/cms/composer.lock` at image build time (`composer install`). Changing the lockfile invalidates that Docker layer and installs the new versions on the next build.

### Update Composer packages

Refresh locked versions within existing constraints (or pass package names).
After editing constraints in `composer.json` (e.g. `^7.0` → `^8.0`), run update for that package so `composer.lock` catches up — do this *before* rebuilding the image:

```
$ bash run.sh --composer-update
$ bash run.sh --composer-update drupal/better_exposed_filters
$ bash run.sh --composer-update drupal/pathauto drupal/admin_toolbar
```

Then commit the updated lockfile and rebuild:

```
$ bash run.sh --build cms
$ bash run.sh --start cms
$ bash run.sh --setup
```

When bumping the Drupal base image tag in the Dockerfiles, also update core packages in the lockfile, e.g. `bash run.sh --composer-update drupal/core-recommended`.

Note: `drupal/smtp` still requires PHPMailer 6.x, while current security advisories are fixed only in PHPMailer 7.4+. `composer.json` temporarily ignores advisories for `phpmailer/phpmailer` so updates can resolve. Remove that ignore once SMTP supports PHPMailer 7.

### Start containers

```
$ bash run.sh --start
```
You can start containers separately by providing service name, e.g. to start `cms` only, run:
```
$ bash run.sh --start cms
```

### Stop containers

```
$ bash run.sh --stop
```
You can stop containers separately by providing service name, e.g. to stop `cms` only, run:
```
$ bash run.sh --stop cms
```

### Start logging

```
$ bash run.sh --log
```

### Enter into container

```
$ bash run.sh --enter
```
By default `cms` conatiner is entered. Yo can enter different conatainer by providing service name, e.g.:
```
$ bash run.sh --enter db
```

### Synchronize core files

```
$ bash run.sh --sync-core
```
This copies drupal core, contributed modules and contributed themes to host. This is useful for development.

### Create website archive

```
$ bash run.sh --archive-dump
```
This creates full website dump (code, files, and database) in `archive` directory.
Note: `cms` service must be running.

### Restore website from archive

```
$ bash run.sh --archive-restore path/to/archive
```
This restores website from given archive dump (code, files, and database).
Note: `cms` service must be running.

## Debugging with Xdebug

VS Code `launch.json` config:
```
{
    "version": "0.2.0",
    "configurations": [
        {
            "name": "Listen for Xdebug on Docker",
            "type": "php",
            "request": "launch",
            "hostname": "0.0.0.0",
            "port": 9003,
            "pathMappings": {
                "/opt/drupal/web": "${workspaceFolder}/services/cms/src"
            },
            "xdebugSettings": {
                "show_hidden": 1
            }
        }
    ]
}

```
