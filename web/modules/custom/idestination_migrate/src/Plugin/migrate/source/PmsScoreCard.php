<?php

namespace Drupal\idestination_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;
use Drupal\migrate\Row;

/**
 * Source plugin for PMS Score Card data from D7.
 *
 * @MigrateSource(
 *   id = "pms_score_card",
 *   source_module = "pms"
 * )
 */
class PmsScoreCard extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    return $this->select('score_card_table', 'sct')
      ->fields('sct', [
        'id',
        'score_card_name',
        'score_card_weight',
        'score_card_status',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'id' => $this->t('Score Card ID'),
      'score_card_name' => $this->t('Score Card Name'),
      'score_card_weight' => $this->t('Score Card Weight'),
      'score_card_status' => $this->t('Status'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'id' => [
        'type' => 'integer',
        'alias' => 'sct',
      ],
    ];
  }

}
