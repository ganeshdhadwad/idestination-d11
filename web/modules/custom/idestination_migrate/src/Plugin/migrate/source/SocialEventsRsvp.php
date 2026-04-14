<?php

namespace Drupal\idestination_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;

/**
 * Source plugin for Social Events RSVP data from D7.
 *
 * @MigrateSource(
 *   id = "social_events_rsvp",
 *   source_module = "idestination_social_events"
 * )
 */
class SocialEventsRsvp extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    return $this->select('social_events_table', 'set')
      ->fields('set', [
        'id',
        'nid',
        'uid',
        'rsvp_status',
        'created',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'id' => $this->t('RSVP ID'),
      'nid' => $this->t('Event Node ID'),
      'uid' => $this->t('User ID'),
      'rsvp_status' => $this->t('RSVP Status (yes/no/maybe)'),
      'created' => $this->t('Created timestamp'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'id' => [
        'type' => 'integer',
        'alias' => 'set',
      ],
    ];
  }

}
