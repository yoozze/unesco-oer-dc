<?php

/**
 * @file
 * Rename homepage Events section eyebrow from Latest to Upcoming.
 *
 * Idempotent. Updates EN and FR translations of the reusable section block.
 *
 * Manual: drush php:script modules/custom/admin/updates/homepage/rename_upcoming_events_section.php
 */

const ADMIN_UPCOMING_EVENTS_SECTION_UUID = '0fa60256-5732-40bc-b932-64541cc70be2';

$entity_repository = \Drupal::service('entity.repository');

/** @var \Drupal\block_content\BlockContentInterface|null $block */
$block = $entity_repository->loadEntityByUuid('block_content', ADMIN_UPCOMING_EVENTS_SECTION_UUID);
if (!$block) {
    throw new \RuntimeException('Upcoming Events section block is missing (uuid ' . ADMIN_UPCOMING_EVENTS_SECTION_UUID . ').');
}

if (!$block->hasField('field_name')) {
    throw new \RuntimeException('Upcoming Events section is missing field_name. Run config:import first.');
}

$messages = [];

$block = $block->getUntranslated();
if ($block->get('field_name')->value !== 'Upcoming') {
    $block->set('field_name', 'Upcoming');
    $block->save();
    $messages[] = 'Updated EN section eyebrow to Upcoming.';
} else {
    $messages[] = 'EN section eyebrow already Upcoming.';
}

if ($block->hasTranslation('fr')) {
    $fr = $block->getTranslation('fr');
    if ($fr->get('field_name')->value !== 'À venir') {
        $fr->set('field_name', 'À venir');
        $fr->save();
        $messages[] = 'Updated FR section eyebrow to À venir.';
    } else {
        $messages[] = 'FR section eyebrow already À venir.';
    }
}

return implode(' ', $messages);
