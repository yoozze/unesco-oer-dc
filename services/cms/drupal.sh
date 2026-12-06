#! /bin/bash
set -e
set -o pipefail

MODE="$1"

# Check if option passed is valid
OPTIONS_ARRAY=(
    "--help"
    "--fix-permissions"
    "--install"
    "--install-modules"
    "--install-site"
)
VALID_OPTION="false"

if [ -z "$1" ]; then
    echo "Please specify an option!"
    IFS=$'\n'; echo "${OPTIONS_ARRAY[*]}"
    exit 1
fi

for k in "${OPTIONS_ARRAY[@]}"; do
    if [ $k = $1 ]; then
        VALID_OPTION="true"
        break
    fi
done

if [ $VALID_OPTION = "false" ]; then
    echo "$1 is not a valid option! Valid options are: "
    IFS=$'\n'; echo "${OPTIONS_ARRAY[*]}"
    exit 1
fi

if [ $MODE = "--help" ]; then
    echo "bash drupal.sh --fix-permissions      | Fix filesystem permissions"
    echo "bash drupal.sh --install              | Install everything"
    echo "bash drupal.sh --install-modules      | Install modules"
    echo "bash drupal.sh --install-site         | Install site"
    echo ""
    echo "Composer packages are managed via services/cms/composer.json + composer.lock."
    echo "Install at image build time with: composer install"
    echo "Update packages with: bash run.sh --composer-update [packages...]"
    exit 0
fi

# Modules enabled via Drush on first install. Package versions come from composer.lock.
MODULES=(
    "admin_toolbar"
    "backup_migrate"
    "coder"
    "coffee"
    "devel"
    "gin"
    "gin_toolbar"
    "pathauto"
    "smtp"
    "file_delete"
    "drush_language"
    "easy_breadcrumb"
    "language_switcher_extended"
    "paragraphs"
    "svg_image"
    "views_bulk_operations"
    "views_data_export"
    "fancy_file_delete"
    "file_replace"
    "node_read_time"
    "addtoany"
    "views_ajax_history"
    "select2"
    "conditional_fields"
    "token"
    "google_analytics"
    "eu_cookie_compliance"
    "restui"
    "file_rename"
    "twig_tweak"
    "better_exposed_filters"
    "facets"
    "form_options_attributes"
    "honeypot"
    "captcha"
    "recaptcha_v3"
)

if [ $MODE = "--install" ] || [ $MODE = "--fix-permissions" ]; then
    echo "Fixing files ownership..."
    chown www-data:www-data web/sites
    chmod 755 web/sites
    chown www-data:www-data web/sites/default
    chmod 755 web/sites/default
    mkdir -p web/sites/default/files
    chown www-data:www-data -R web/sites/default/files
    chmod 755 web/sites/default/files
fi

if [ $MODE = "--install" ] || [ $MODE = "--install-site" ]; then
    echo "Installing site..."
    drush site:install \
        --site-name="$SITE_NAME" \
        --site-mail="$SITE_MAIL" \
        --account-name="$ACCOUNT_NAME" \
        --account-mail="$ACCOUNT_MAIL" \
        --account-pass="$ACCOUNT_NAME" \
        --db-url=mysql://$DB_USER:$DB_PASSWORD@db:$DB_PORT/$DB_NAME \
        --yes
fi

if [ $MODE = "--install" ] || [ $MODE = "--install-modules" ]; then
    echo "Installing modules..."

    # Install modules
    cmd="drush pm:install --yes"

    # - Core
    cmd="$cmd admin"
    cmd="$cmd config_translation"
    cmd="$cmd content_translation"
    cmd="$cmd language"
    cmd="$cmd locale"
    cmd="$cmd layout_builder"
    cmd="$cmd workflows"
    cmd="$cmd content_moderation"
    cmd="$cmd basic_auth"
    cmd="$cmd rest"
    cmd="$cmd serialization"
    cmd="$cmd media_library"

    # - Contrib
    for name in "${MODULES[@]}"; do
        if
            [ $name = "gin" ] ||
            [ $name = "gin_toolbar" ] ||
            [ $name = "coder" ];
        then
            continue
        fi

        cmd="$cmd $name"

        if [ $name = "admin_toolbar" ]; then
            cmd="$cmd admin_toolbar_tools"
        fi

        if [ $name = "devel" ]; then
            cmd="$cmd devel_generate"
        fi

        if [ $name = "select2" ]; then
            cmd="$cmd select2_facets"
            cmd="$cmd select2_publish"
        fi
    done

    # - Custom
    cmd="$cmd custom_access_control"
    cmd="$cmd custom_routes"
    cmd="$cmd twig_extension"
    cmd="$cmd public_api"

    eval $cmd

    # Install themes
    drush theme:install --yes unesco_oer_dc gin
    drush pm:install --yes gin_toolbar

    # Configure
    drush config:set --yes system.theme default unesco_oer_dc
    drush config:set --yes system.theme admin gin
    drush config:set --yes smtp.settings smtp_on on

    # Add languages
    drush language-add fr
fi
