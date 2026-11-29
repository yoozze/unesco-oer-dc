<?php

function unesco_oer_dc_form_alter(&$form, &$form_state, $form_id) {
    if ($form_id === 'comment_comment_delete_form') {
        if (isset($form['actions']['submit'])) {
            $form['actions']['submit']['#button_variant'] = 'filled_danger';
            $form['actions']['submit']['#leading_icon'] = 'delete';
        }

        $form_object = $form_state->getFormObject();
        if ($form_object && method_exists($form_object, 'getEntity')) {
            $comment = $form_object->getEntity();
            if ($comment) {
                $subject = trim((string) $comment->getSubject());
                if ($subject !== '') {
                    $form['#comment_subject'] = $subject;
                }

                $body = '';
                if ($comment->hasField('comment_body') && !$comment->get('comment_body')->isEmpty()) {
                    $body = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $comment->get('comment_body')->value)) ?? '');
                }

                if ($body !== '') {
                    $form['#comment_excerpt'] = mb_strlen($body) > 160
                        ? mb_substr($body, 0, 157) . '…'
                        : $body;
                }
            }
        }
    }

    if ($form_id === 'comment_resource_feedback_form') {
        // $form['actions']['submit']['#trailing_icon'] = 'arrow-right-alt';
        $form['actions']['submit']['#value'] = t('Submit');
        $form['field_comment_action_area_i']['#states'] = [
            'visible' => [
                ':input[name^="field_recommendations_i["]' => ['checked' => TRUE]
            ]
        ];
        $form['field_comment_action_area_ii']['#states'] = [
            'visible' => [
                ':input[name^="field_recommendations_ii["]' => ['checked' => TRUE]
            ]
        ];
        $form['field_comment_action_area_iii']['#states'] = [
            'visible' => [
                ':input[name^="field_recommendations_iii["]' => ['checked' => TRUE]
            ]
        ];
        $form['field_comment_action_area_iv']['#states'] = [
            'visible' => [
                ':input[name^="field_recommendations_iv["]' => ['checked' => TRUE]
            ]
        ];
        $form['field_comment_action_area_v']['#states'] = [
            'visible' => [
                ':input[name^="field_recommendations_v["]' => ['checked' => TRUE]
            ]
        ];
    } else if ($form_id === 'node_event_form') {
        // $field_area_of_action = $form['field_area_of_action'];
        // Set default value
        // $form['field_area_of_action']['widget']['#default_value'] = ['985'];
        // $default_value = $form['field_area_of_action']['widget']['#default_value'];
        // $field_area_of_action['widget']['#value'] = ['985'];
    }

    if ($form_id === 'views_exposed_form' && unesco_oer_dc_is_content_listing_exposed_form($form['#id'] ?? '')) {
        $form['#after_build'][] = 'unesco_oer_dc_content_listing_exposed_form_after_build';
    }

    if ($form_id === 'views_exposed_form' && str_starts_with($form['#id'] ?? '', 'views-exposed-form-media-library')) {
        if (isset($form['name'])) {
            if (empty($form['name']['#title'])) {
                $form['name']['#title'] = t('Name');
            }
            $form['name']['#title_display'] = 'after';
            $form['name']['#attributes']['placeholder'] = ' ';
        }
        if (isset($form['sort_by'])) {
            $form['sort_by']['#title_display'] = 'after';
        }
    }

    if (
        !empty($form['#attributes']['class'])
        && is_array($form['#attributes']['class'])
        && in_array('js-media-library-add-form', $form['#attributes']['class'], TRUE)
    ) {
        if (isset($form['container']['upload'])) {
            $form['container']['upload']['#title_display'] = 'after';
        }
        if (isset($form['actions']['save_insert'])) {
            $form['actions']['save_insert']['#button_variant'] = 'outlined';
        }
    }
}

function unesco_oer_dc_theme_suggestions_form_alter(&$suggestions, &$variables) {
    $element = &$variables['element'];
    $suggestions[] = 'form__' . clean_suggetion($element['#form_id']);
    $suggestions[] = 'form__' . clean_suggetion($element['#id']);

    if (!empty($element['#id']) && str_starts_with($element['#id'], 'views-exposed-form-media-library')) {
        $suggestions[] = 'form__views_exposed_form_media_library';
    }

    // Reuse the simplified submit form templates for contribution edits.
    $form_id = $element['#form_id'] ?? '';
    if (preg_match('/^node_(news|event|resource)_edit_form$/', $form_id, $matches)) {
        $suggestions[] = 'form__node_' . $matches[1] . '_form';
    }

    // Comment create/edit share form_id; use a dedicated edit card on the edit route.
    if (
        $form_id === 'comment_comment_form'
        && \Drupal::routeMatch()->getRouteName() === 'entity.comment.edit_form'
    ) {
        $suggestions[] = 'form__comment_comment_edit_form';
    }
}

function unesco_oer_dc_preprocess_form(&$variables) {
    $form_id = $variables['element']['#form_id'] ?? '';
    $titles = [
        'node_news_form' => t('Submit news'),
        'node_news_edit_form' => t('Edit news'),
        'node_event_form' => t('Submit event'),
        'node_event_edit_form' => t('Edit event'),
        'node_resource_form' => t('Submit resource'),
        'node_resource_edit_form' => t('Edit resource'),
    ];
    if (isset($titles[$form_id])) {
        $variables['form_title'] = $titles[$form_id];
    }

    if (
        $form_id === 'comment_comment_form'
        && \Drupal::routeMatch()->getRouteName() === 'entity.comment.edit_form'
    ) {
        $variables['form_title'] = t('Edit comment');
    }
}

/**
 * Whether the exposed form belongs to a content listing page display.
 */
function unesco_oer_dc_is_content_listing_exposed_form(string $form_html_id): bool {
    return (bool) preg_match('/^views-exposed-form-(news|resources|events|activities|updates|users)-/', $form_html_id);
}

/**
 * Adjusts exposed forms on content listing pages.
 */
function unesco_oer_dc_content_listing_exposed_form_after_build(array $form, \Drupal\Core\Form\FormStateInterface $form_state): array {
    if (isset($form['search'])) {
        $form['search']['#control_size'] = NULL;
    }

    // BEF pill links: need data-name; drop radios fieldset wrapper so
    // id/attributes are not duplicated on fieldset + bef-links div.
    foreach (['timing' => 'edit-timing', 'official_only' => 'edit-official-only'] as $key => $fallback_id) {
        if (!isset($form[$key])) {
            continue;
        }

        $form[$key]['#title_display'] = 'invisible';
        $form[$key]['#pre_render'][] = static function (array $element) use ($key, $fallback_id): array {
            $element['#theme_wrappers'] = array_values(array_filter(
                $element['#theme_wrappers'] ?? [],
                static fn($wrapper) => !in_array($wrapper, ['fieldset', 'radios'], TRUE)
            ));

            // Composite prerender rewrites id to "…--wrapper" for the fieldset.
            // BEF also renders a hidden input as id="edit-{name}" — use a
            // distinct id on the links wrapper to avoid duplicates.
            $element['#attributes']['id'] = ($element['#id'] ?? $fallback_id) . '-links';

            $name = $element['#name'] ?? $key;
            $element['#attributes']['data-name'] = $name;
            $element['#attributes']['class'][] = 'c-filter-pills';

            return $element;
        };
    }

    return $form;
}

/**
 * Prepares variables for datetime wrapper templates.
 */
function unesco_oer_dc_preprocess_datetime_wrapper(&$variables) {
    $element = $variables['element'];

    if (!empty($element['date']['#id'])) {
        if ($variables['title_attributes'] instanceof \Drupal\Core\Template\Attribute) {
            $variables['title_attributes']->setAttribute('for', $element['date']['#id']);
        } else {
            $variables['title_attributes']['for'] = $element['date']['#id'];
        }
    }
}
