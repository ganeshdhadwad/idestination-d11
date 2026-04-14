<?php

namespace Drupal\idestination_social_events\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for Social Events module.
 */
class SocialEventsController extends ControllerBase {

  protected Connection $database;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  /**
   * Social events listing page.
   *
   * D7: social_events_list_callback()
   */
  public function socialEventsList(): array {
    $uid = $this->currentUser()->id();
    $current_timestamp = time();

    // Get nodes where current user is invited.
    $node_ids = [];

    // 1. Get nodes from social_events_table where user is in invited_friends.
    $table_results = $this->database->select('social_events_table', 's')
      ->fields('s', ['node_id', 'invited_friends_uid'])
      ->execute()
      ->fetchAll();

    foreach ($table_results as $row) {
      $friends = explode(',', $row->invited_friends_uid);
      if (in_array($uid, $friends)) {
        $node_ids[] = $row->node_id;
      }
    }

    // 2. Get nodes where user is in field_invite_people.
    $query = $this->database->select('node_field_data', 'n');
    $query->join('node__field_invite_people', 'fip', 'fip.entity_id = n.nid');
    $query->fields('n', ['nid']);
    $query->condition('n.type', 'social_events');
    $query->condition('fip.field_invite_people_target_id', $uid);
    $tagged_nodes = $query->execute()->fetchCol();
    $node_ids = array_merge($node_ids, $tagged_nodes);

    // 3. Get nodes with "All" invite type.
    $query = $this->database->select('node_field_data', 'n');
    $query->join('node__field_invite', 'fi', 'fi.entity_id = n.nid');
    $query->fields('n', ['nid']);
    $query->condition('n.type', 'social_events');
    $query->condition('fi.field_invite_value', 'All');
    $all_nodes = $query->execute()->fetchCol();
    $node_ids = array_merge($node_ids, $all_nodes);

    // 4. Get self-created nodes.
    $query = $this->database->select('node_field_data', 'n');
    $query->fields('n', ['nid']);
    $query->condition('n.type', 'social_events');
    $query->condition('n.uid', $uid);
    $self_nodes = $query->execute()->fetchCol();
    $node_ids = array_merge($node_ids, $self_nodes);

    $node_ids = array_unique($node_ids);
    rsort($node_ids);

    $default_image = 'public://default_images/header-social-events.jpg';
    $items = [];

    $node_storage = $this->entityTypeManager()->getStorage('node');
    foreach ($node_ids as $nid) {
      $node = $node_storage->load($nid);
      if (!$node || $node->bundle() !== 'social_events') {
        continue;
      }

      // Check event date is in the future.
      if ($node->hasField('field_social_event_date') && !$node->get('field_social_event_date')->isEmpty()) {
        $event_date = $node->get('field_social_event_date')->value;
        if (strtotime($event_date) < $current_timestamp) {
          continue;
        }
      }

      $title = $node->getTitle();
      $image_url = '';
      if ($node->hasField('field_social_event_image') && !$node->get('field_social_event_image')->isEmpty()) {
        $file = $node->get('field_social_event_image')->entity;
        if ($file) {
          $image_url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
        }
      }
      if (!$image_url) {
        $image_url = \Drupal::service('file_url_generator')->generateAbsoluteString($default_image);
      }

      $node_url = Url::fromRoute('entity.node.canonical', ['node' => $nid])->toString();

      $items[] = [
        '#markup' => '<div class="social-events-list-image col-lg-4 col-md-4 col-sm-4 col-xs-12">'
          . '<a href="' . $node_url . '" class="social-img"><img src="' . $image_url . '" width="366" height="209"></a>'
          . '<a href="' . $node_url . '" class="social-title"><strong>' . $title . '</strong></a>'
          . '</div>',
      ];
    }

    $build = [];
    $build['create_link'] = [
      '#type' => 'link',
      '#title' => $this->t('Create New Event'),
      '#url' => Url::fromRoute('node.add', ['node_type' => 'social_events']),
      '#attributes' => ['class' => ['btn']],
    ];
    $build['events'] = [
      '#prefix' => '<div class="social-events-list">',
      '#suffix' => '</div>',
      'items' => $items,
    ];

    return $build;
  }

  /**
   * RSVP Yes count page.
   *
   * D7: social_events_yes_count()
   */
  public function yesCount(string $nid): array {
    return $this->buildRsvpCountPage($nid, 'social_events_yes', $this->t('Yes'));
  }

  /**
   * RSVP No count page.
   *
   * D7: social_events_no_count()
   */
  public function noCount(string $nid): array {
    return $this->buildRsvpCountPage($nid, 'social_events_no', $this->t('No'));
  }

  /**
   * RSVP Maybe count page.
   *
   * D7: social_events_maybe_count()
   */
  public function maybeCount(string $nid): array {
    return $this->buildRsvpCountPage($nid, 'social_events_maybe', $this->t('Maybe'));
  }

  /**
   * Build RSVP count page for a given flag type.
   */
  protected function buildRsvpCountPage(string $nid, string $flag_id, $label): array {
    $node = $this->entityTypeManager()->getStorage('node')->load($nid);
    if (!$node) {
      return ['#markup' => $this->t('Event not found.')];
    }

    $title = $node->getTitle();

    // Query flag module for flaggings.
    // In D11, Flag module stores flaggings as entities.
    $names = [];
    try {
      $flag_storage = $this->entityTypeManager()->getStorage('flagging');
      $flaggings = $flag_storage->loadByProperties([
        'flag_id' => $flag_id,
        'entity_type' => 'node',
        'entity_id' => $nid,
      ]);

      foreach ($flaggings as $flagging) {
        $flag_uid = $flagging->getOwnerId();
        $user = $this->entityTypeManager()->getStorage('user')->load($flag_uid);
        if ($user) {
          $first = $user->get('field_first_name')->value ?? '';
          $last = $user->get('field_last_name')->value ?? '';
          $names[] = [trim($first . ' ' . $last)];
        }
      }
    }
    catch (\Exception $e) {
      // Flag module might not be installed yet.
    }

    $build = [];
    $build['title'] = [
      '#markup' => '<div class="' . $flag_id . '-flag-content-title">' . $title . '</div>',
    ];

    if (!empty($names)) {
      $build['table'] = [
        '#type' => 'table',
        '#header' => [$this->t('Name')],
        '#rows' => $names,
      ];
      $build['pager'] = ['#type' => 'pager'];
    }
    else {
      $build['empty'] = [
        '#markup' => '<div class="' . $flag_id . '-flag-content-node-not-found">'
          . $this->t('There are no users who responded @label.', ['@label' => $label])
          . '</div>',
      ];
    }

    return $build;
  }

}
