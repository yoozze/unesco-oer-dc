<?php

use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Url;
use Drupal\image\Entity\ImageStyle;
use Drupal\node\NodeInterface;

/**
 * Implements theme hooks for node.
 */

/**
 * Implements hook_entity_view_alter().
 */
function unesco_oer_dc_entity_view_alter(array &$build, EntityInterface $entity, $display) {
    if ($entity->getEntityTypeId() !== 'node' || $entity->bundle() !== 'oer_observatory') {
        return;
    }

    $build['#cache']['contexts'][] = 'url.query_args:view';
    $build['#cache']['contexts'][] = 'url.query_args:area';
}

function unesco_oer_dc_theme_suggestions_node_alter(&$suggestions, &$variables) {
    $node_name = get_node_name($variables['elements']['#attributes']['data-history-node-id']);
    if (!empty($node_name)) {
        $suggestions[] = 'node__' . clean_suggetion($node_name);
    }
}

/**
 * Implements hook_preprocess_HOOK() for node.html.twig.
 */
function unesco_oer_dc_preprocess_node(&$variables) {

    $node = $variables['node'];
    $node_type = $node->getType();

    if ($node_type === 'resource' && $node->hasField('field_url') && !$node->get('field_url')->isEmpty()) {
        $url = $node->get('field_url')->uri;
        $embed = get_video_embed($url, 560 * 2, 315 * 2);
        if ($embed) {
            $variables['video_embed'] = $embed;
        }
    }

    if ($node_type === 'event') {
        if ($node->hasField('field_video') && !$node->get('field_video')->isEmpty()) {
            $media = $node->get('field_video')->entity;
            if ($media) {
                $variables['video_media'] = \Drupal::entityTypeManager()
                    ->getViewBuilder('media')
                    ->view($media, 'default');
            }
        }

        if (function_exists('admin_event_is_upcoming') && admin_event_is_upcoming($node)) {
            $variables['is_upcoming'] = TRUE;
            $variables['upcoming_label'] = admin_event_upcoming_label();
            $existing_max_age = $variables['#cache']['max-age'] ?? Cache::PERMANENT;
            $variables['#cache']['max-age'] = $existing_max_age === Cache::PERMANENT
                ? 3600
                : min($existing_max_age, 3600);
        } else {
            $variables['is_upcoming'] = FALSE;
        }
    }

    if ($node_type === 'news') {
        $badge = get_news_source_badge($node);
        if ($badge) {
            $variables['news_source_badge'] = $badge;
            $term = $node->get('field_news_source')->entity;
            if ($term) {
                $variables['#cache']['tags'] = \Drupal\Core\Cache\Cache::mergeTags(
                    $variables['#cache']['tags'] ?? [],
                    $term->getCacheTags()
                );
            }
        }
    }

    // Hide unusable field_image so teasers/full views can use placeholders.
    if (
        !empty($variables['content']['field_image'])
        && $node->hasField('field_image')
        && !$node->get('field_image')->isEmpty()
    ) {
        $media = $node->get('field_image')->entity;
        $media_id = $media ? $media->id() : NULL;
        $style = ($variables['view_mode'] ?? '') === 'full' ? 'jumbo' : 'grid_item';
        if (!$media_id || !get_media_image($media_id, $style)) {
            unset($variables['content']['field_image']);
        }
    }

    if (
        in_array($node_type, ['event', 'resource', 'news'], TRUE)
        && ($variables['view_mode'] ?? '') === 'teaser'
        && unesco_oer_dc_is_content_listing_teaser()
        && (bool) $node->isSticky()
    ) {
        $variables['show_sticky_indicator'] = TRUE;
        $variables['sticky_label'] = (string) t('Pinned');
    }

    if (in_array($node_type, ['event', 'resource', 'news'])) {
        $author = $node->getOwner();
        if ($author) {
            $variables['#cache']['tags'] = \Drupal\Core\Cache\Cache::mergeTags(
                $variables['#cache']['tags'] ?? [],
                $author->getCacheTags()
            );
            $variables['author_display_name'] = get_user_display_name($author);

            // Only link when the author opts into a public profile (field_share_profile).
            // System source accounts (e.g. eventregistry) keep share off and stay unlinked.
            $share_profile = $author->hasField('field_share_profile')
                && (bool) $author->get('field_share_profile')->value;
            if (!empty($variables['author_name']) && $share_profile) {
                $variables['author_url'] = Url::fromRoute('entity.user.canonical', ['user' => $author->id()])->toString();
            } else {
                $variables['author_name'] = NULL;
            }

            $picture = $author->get('user_picture')->entity;
            $picture_classes = ['c-user__picture'];
            if ($picture) {
                $file_uri = $picture->getFileUri();
                $is_svg = str_ends_with(strtolower($file_uri), '.svg');
                if ($is_svg) {
                    $picture_classes[] = 'c-user__picture--logo';
                }

                $uri = $is_svg
                    ? \Drupal::service('file_url_generator')->generateAbsoluteString($file_uri)
                    : ImageStyle::load('thumbnail')->buildUrl($file_uri);
            } else {
                $uri = generate_avatar($author, 100);
            }

            $variables['author_picture'] = [
                '#theme' => 'image',
                '#uri' => $uri,
                '#alt' => $variables['author_display_name'],
                '#attributes' => [
                    'class' => $picture_classes,
                ],
            ];
        }
    }

    // External news: prefer field_author, then field_source in the header
    // (with initials avatar), not the system user.
    if (
        $node_type === 'news'
        && !empty($variables['news_source_badge']['source_key'])
        && $variables['news_source_badge']['source_key'] !== 'oerdc'
    ) {
        $header_name = '';
        if ($node->hasField('field_author') && !$node->get('field_author')->isEmpty()) {
            $header_name = trim((string) $node->get('field_author')->value);
        }

        if ($header_name === '' && $node->hasField('field_source') && !$node->get('field_source')->isEmpty()) {
            $header_name = trim((string) $node->get('field_source')->value);
        }

        if ($header_name !== '') {
            $variables['author_display_name'] = $header_name;
            $variables['author_name'] = NULL;
            unset($variables['author_url']);
            $variables['author_picture'] = [
                '#theme' => 'image',
                '#uri' => generate_avatar_from_name($header_name, 100),
                '#alt' => $header_name,
                '#attributes' => [
                    'class' => ['c-user__picture'],
                ],
            ];
        }
    }
}

/**
 * Whether the current request is a news / events / resources listing page.
 */
function unesco_oer_dc_is_content_listing_teaser(): bool {
    $route_name = \Drupal::routeMatch()->getRouteName() ?? '';
    if (preg_match('/^view\.(news|events|resources)\./', $route_name)) {
        return TRUE;
    }

    // Views AJAX rebuilds listing rows after filter changes.
    if ($route_name === 'views.ajax') {
        $request = \Drupal::request();
        $view_name = $request->request->get('view_name') ?? $request->query->get('view_name');
        return in_array($view_name, ['news', 'events', 'resources'], TRUE);
    }

    return FALSE;
}
