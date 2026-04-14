<?php

namespace Drupal\pms\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for editing an employee's score.
 *
 * D7: edit_employee_score_form()
 */
class EditEmployeeScoreForm extends FormBase {

  protected Connection $database;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  public function getFormId(): string {
    return 'pms_edit_employee_score_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $uid = NULL, ?string $score_card_id = NULL): array {
    $form['uid'] = ['#type' => 'hidden', '#value' => $uid];
    $form['score_card_id'] = ['#type' => 'hidden', '#value' => $score_card_id];

    // Load score card definitions for this score card.
    $definitions = $this->database->select('score_card_definition', 'scd')
      ->fields('scd')
      ->condition('score_card_code', $score_card_id)
      ->execute()
      ->fetchAll();

    foreach ($definitions as $def) {
      // Load existing score if any.
      $existing = $this->database->select('employee_score', 'es')
        ->fields('es', ['score'])
        ->condition('uid', $uid)
        ->condition('definition_id', $def->id)
        ->execute()
        ->fetchField();

      $form['scores'][$def->id] = [
        '#type' => 'number',
        '#title' => $def->kra . ' (' . $def->kra_type . ', Weight: ' . $def->kra_weightage . ')',
        '#default_value' => $existing ?: 0,
        '#min' => 0,
        '#max' => 100,
      ];
    }

    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Save Scores')];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $uid = $form_state->getValue('uid');
    $scores = $form_state->getValue('scores') ?? [];

    foreach ($scores as $definition_id => $score) {
      $this->database->merge('employee_score')
        ->keys([
          'uid' => $uid,
          'definition_id' => $definition_id,
        ])
        ->fields([
          'score' => $score,
        ])
        ->execute();
    }

    $this->messenger()->addStatus($this->t('Employee scores have been saved.'));
    $form_state->setRedirect('pms.employee_score_view');
  }

}
