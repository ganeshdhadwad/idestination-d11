<?php

namespace Drupal\idestination_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;

/**
 * Source plugin for PMS Employee Score data from D7.
 *
 * @MigrateSource(
 *   id = "pms_employee_score",
 *   source_module = "pms"
 * )
 */
class PmsEmployeeScore extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    return $this->select('employee_score_table', 'est')
      ->fields('est', [
        'id',
        'uid',
        'score_card_id',
        'definition_id',
        'score',
        'year',
        'quarter',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'id' => $this->t('Score ID'),
      'uid' => $this->t('User ID'),
      'score_card_id' => $this->t('Score Card ID'),
      'definition_id' => $this->t('Definition ID'),
      'score' => $this->t('Score'),
      'year' => $this->t('Year'),
      'quarter' => $this->t('Quarter'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'id' => [
        'type' => 'integer',
        'alias' => 'est',
      ],
    ];
  }

}
