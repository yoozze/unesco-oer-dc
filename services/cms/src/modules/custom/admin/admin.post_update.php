<?php

/**
 * @file
 * Post-update hooks for the Admin module.
 *
 * Preferred place for data / content migrations. These run during
 * `drush updatedb` after any hook_update_N. With deploy order
 * config:import → updatedb, required fields and bundles already exist.
 *
 * Keep hooks thin: call admin_run_update_script() and put logic in
 * updates/<feature>/*.php (idempotent, throw on missing config).
 *
 * Do NOT use admin.install hook_update_N for this kind of work unless you
 * need ordered schema changes.
 *
 * @see updates/README.md
 * @see admin_run_update_script()
 * @see admin.install
 */

/**
 * Migrate homepage hero block content into hero_slide paragraphs.
 */
function admin_post_update_migrate_hero_slides(&$sandbox = NULL) {
    return admin_run_update_script('hero/migrate_slides.php');
}

/**
 * Set field_enabled = 1 on existing hero_slide paragraphs with empty values.
 */
function admin_post_update_enable_hero_slides(&$sandbox = NULL) {
    return admin_run_update_script('hero/enable_slides.php');
}

/**
 * Seed shared news-ingestion prerequisites (oerdc term, ISO codes, backfill).
 *
 * Per-source terms/users are created by each source module, not this update.
 */
function admin_post_update_seed_news_ingestion_prerequisites(&$sandbox = NULL) {
  return admin_run_update_script('news_ingestion/seed_news_ingestion_prerequisites.php');
}

/**
 * Sync news_sources term icons for listing badges (oerdc + eventregistry).
 */
function admin_post_update_sync_news_source_icons(&$sandbox = NULL) {
  return admin_run_update_script('news_ingestion/sync_news_source_icons.php');
}

/**
 * Backfill Update month (field_update_date) from Authored on (created).
 */
function admin_post_update_migrate_update_dates(&$sandbox = NULL) {
  return admin_run_update_script('update_content/migrate_update_dates.php');
}

/**
 * Add Latest Resources section block + homepage Layout Builder placement.
 */
function admin_post_update_add_homepage_latest_resources(&$sandbox = NULL) {
  return admin_run_update_script('homepage/add_latest_resources_section.php');
}

/**
 * Make Custom menu link URLs (Link field) translatable per language.
 */
function admin_post_update_make_menu_link_url_translatable(&$sandbox = NULL) {
  return admin_run_update_script('menu_link/make_link_translatable.php');
}

/**
 * Set field_enabled = 1 on existing observatory_view paragraphs with empty values.
 */
function admin_post_update_enable_observatory_views(&$sandbox = NULL) {
  return admin_run_update_script('observatory/enable_views.php');
}

/**
 * Point Join banner CTA at the KoboToolbox membership form.
 */
function admin_post_update_update_join_banner_link(&$sandbox = NULL) {
  return admin_run_update_script('join_banner/update_join_link.php');
}

/**
 * Rename homepage Events section eyebrow from Latest to Upcoming.
 */
function admin_post_update_rename_upcoming_events_section(&$sandbox = NULL) {
  return admin_run_update_script('homepage/rename_upcoming_events_section.php');
}
