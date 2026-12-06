<?php

/**
 * @file
 * Homepage events teaser: upcoming first, backfill with recent past.
 */

use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\node\NodeInterface;

/**
 * UUID of the homepage Events section block.
 */
const ADMIN_HOMEPAGE_EVENTS_SECTION_UUID = '0fa60256-5732-40bc-b932-64541cc70be2';

/**
 * Homepage events teaser limit (matches views.view.upcoming_events pager).
 */
const ADMIN_HOMEPAGE_EVENTS_LIMIT = 4;

/**
 * Current UTC datetime string in field storage format.
 */
function admin_events_now_storage(): string {
    return gmdate(
        DateTimeItemInterface::DATETIME_STORAGE_FORMAT,
        \Drupal::time()->getRequestTime()
    );
}

/**
 * Whether an event has not started yet (start date >= now).
 */
function admin_event_is_upcoming(NodeInterface $node): bool {
    if (!$node->hasField('field_start_date') || $node->get('field_start_date')->isEmpty()) {
        return FALSE;
    }

    return $node->get('field_start_date')->value >= admin_events_now_storage();
}

/**
 * Translated "Upcoming" label for chips / eyebrows.
 */
function admin_event_upcoming_label(): string {
    return (string) t('Upcoming');
}

/**
 * Load homepage event teasers: upcoming first, pad with recent past.
 *
 * Promoted events are preferred within each bucket (Feature on homepage).
 *
 * @param int $limit
 *   Maximum number of events to return.
 *
 * @return array{
 *   nodes: \Drupal\node\NodeInterface[],
 *   eyebrow: string|null,
 *   upcoming_count: int,
 *   past_count: int
 * }
 *   Ordered nodes and section eyebrow (Upcoming / Latest / NULL when mixed).
 */
function admin_homepage_events_teaser(int $limit = ADMIN_HOMEPAGE_EVENTS_LIMIT): array {
    $langcode = \Drupal::languageManager()->getCurrentLanguage()->getId();
    $static = &drupal_static(__FUNCTION__, []);
    $cid = $limit . ':' . $langcode;
    if (isset($static[$cid])) {
        return $static[$cid];
    }

    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $now = admin_events_now_storage();

    $upcoming_ids = $storage->getQuery()
        ->accessCheck(TRUE)
        ->condition('type', 'event')
        ->condition('status', 1)
        ->condition('field_start_date', $now, '>=')
        ->sort('promote', 'DESC')
        ->sort('field_start_date', 'ASC')
        ->range(0, $limit)
        ->execute();
    $upcoming_ids = array_values($upcoming_ids);

    $past_ids = [];
    $needed = $limit - count($upcoming_ids);
    if ($needed > 0) {
        $past_ids = $storage->getQuery()
            ->accessCheck(TRUE)
            ->condition('type', 'event')
            ->condition('status', 1)
            ->condition('field_start_date', $now, '<')
            ->sort('promote', 'DESC')
            ->sort('field_start_date', 'DESC')
            ->range(0, $needed)
            ->execute();
        $past_ids = array_values($past_ids);
    }

    $ids = array_merge($upcoming_ids, $past_ids);
    $loaded = $ids ? $storage->loadMultiple($ids) : [];
    $nodes = [];
    foreach ($ids as $id) {
        if (isset($loaded[$id]) && $loaded[$id] instanceof NodeInterface) {
            $nodes[] = $loaded[$id];
        }
    }

    $upcoming_count = count($upcoming_ids);
    $past_count = count($past_ids);

    if ($upcoming_count > 0 && $past_count === 0) {
        $eyebrow = admin_event_upcoming_label();
    } elseif ($upcoming_count === 0 && $past_count > 0) {
        $eyebrow = (string) t('Latest');
    } else {
        // Mixed upcoming + past, or no events at all.
        $eyebrow = NULL;
    }

    $result = [
        'nodes' => $nodes,
        'eyebrow' => $eyebrow,
        'upcoming_count' => $upcoming_count,
        'past_count' => $past_count,
    ];
    $static[$cid] = $result;

    return $result;
}
