<?php

namespace Drupal\idestination_migrate\Plugin\migrate\source;

use Drupal\migrate\Plugin\migrate\source\SqlBase;

/**
 * Source plugin for PMS Score Card Definition data from D7.
 *
 * @MigrateSource(
 *   id = "pms_score_card_definition",
 *   source_module = "pms"
 * )
 */
class PmsScoreCardDefinition extends SqlBase {

  /**
   * {@inheritdoc}
   */
  public function query() {
    return $this->select('score_card_definition', 'scd')
      ->fields('scd', [
        'id',
        'score_card_id',
        'definition_name',
        'definition_weight',
        'definition_status',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  public function fields() {
    return [
      'id' => $this->t('Definition ID'),
      'score_card_id' => $this->t('Score Card ID'),
      'definition_name' => $this->t('Definition Name'),
      'definition_weight' => $this->t('Definition Weight'),
      'definition_status' => $this->t('Status'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getIds() {
    return [
      'id' => [
        'type' => 'integer',
        'alias' => 'scd',
      ],
    ];
  }

}
