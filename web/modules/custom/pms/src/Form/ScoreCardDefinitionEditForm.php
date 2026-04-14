<?php

namespace Drupal\pms\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for editing a score card definition.
 *
 * D7: score_card_definition_edit_confirm()
 */
class ScoreCardDefinitionEditForm extends FormBase {

  protected Connection $database;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  public function getFormId(): string {
    return 'pms_score_card_definition_edit_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $id = NULL): array {
    $record = $this->database->select('score_card_definition', 'scd')
      ->fields('scd')
      ->condition('id', $id)
      ->execute()
      ->fetchObject();

    $score_codes_query = $this->database->select('score_card', 'sc')
      ->fields('sc', ['id'])
      ->execute()
      ->fetchAll();
    $score_codes = [];
    foreach ($score_codes_query as $codes) {
      $score_codes[$codes->id] = $codes->id;
    }

    $form['id'] = ['#type' => 'hidden', '#value' => $id];

    $form['score_def_form'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Edit Score Card Definition'),
      '#tree' => TRUE,
    ];
    $form['score_def_form']['score_card_code'] = [
      '#type' => 'select',
      '#title' => $this->t('Score Card Code'),
      '#options' => $score_codes,
      '#default_value' => $record->score_card_code ?? '',
      '#required' => TRUE,
    ];
    $form['score_def_form']['kra'] = [
      '#type' => 'textfield',
      '#title' => $this->t('KRA'),
      '#default_value' => $record->kra ?? '',
      '#required' => TRUE,
    ];
    $form['score_def_form']['kra_type'] = [
      '#type' => 'select',
      '#title' => $this->t('KRA Type'),
      '#options' => ['Objective' => $this->t('Objective'), 'Subjective' => $this->t('Subjective')],
      '#default_value' => $record->kra_type ?? '',
      '#required' => TRUE,
    ];
    $form['score_def_form']['kra_weightage'] = [
      '#type' => 'number',
      '#title' => $this->t('KRA Weightage'),
      '#default_value' => $record->kra_weightage ?? 0,
      '#required' => TRUE,
      '#min' => 0,
      '#max' => 100,
    ];

    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Update')];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $values = $form_state->getValue('score_def_form');
    $this->database->update('score_card_definition')
      ->fields([
        'score_card_code' => $values['score_card_code'],
        'kra' => $values['kra'],
        'kra_type' => $values['kra_type'],
        'kra_weightage' => $values['kra_weightage'],
      ])
      ->condition('id', $form_state->getValue('id'))
      ->execute();

    $this->messenger()->addStatus($this->t('Score card definition has been updated.'));
    $form_state->setRedirect('pms.score_definition_view');
  }

}
