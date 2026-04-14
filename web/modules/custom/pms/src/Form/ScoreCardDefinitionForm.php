<?php

namespace Drupal\pms\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for adding a score card definition.
 *
 * D7: score_card_definition_form()
 */
class ScoreCardDefinitionForm extends FormBase {

  /**
   * The database connection.
   */
  protected Connection $database;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'pms_score_card_definition_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    // Load score card codes for select options.
    $score_codes_query = $this->database->select('score_card', 'sc')
      ->fields('sc', ['id'])
      ->execute()
      ->fetchAll();
    $score_codes = [];
    foreach ($score_codes_query as $codes) {
      $score_codes[$codes->id] = $codes->id;
    }

    $form['score_def_form'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Add Score Card Definition'),
      '#tree' => TRUE,
    ];

    $form['score_def_form']['score_card_code'] = [
      '#type' => 'select',
      '#title' => $this->t('Score Card Code'),
      '#options' => $score_codes,
      '#required' => TRUE,
    ];

    $form['score_def_form']['kra'] = [
      '#type' => 'textfield',
      '#title' => $this->t('KRA'),
      '#required' => TRUE,
    ];

    $form['score_def_form']['kra_type'] = [
      '#type' => 'select',
      '#title' => $this->t('KRA Type'),
      '#options' => [
        'Objective' => $this->t('Objective'),
        'Subjective' => $this->t('Subjective'),
      ],
      '#required' => TRUE,
    ];

    $form['score_def_form']['kra_weightage'] = [
      '#type' => 'number',
      '#title' => $this->t('KRA Weightage'),
      '#required' => TRUE,
      '#min' => 0,
      '#max' => 100,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $values = $form_state->getValue('score_def_form');

    $this->database->insert('score_card_definition')
      ->fields([
        'score_card_code' => $values['score_card_code'],
        'kra' => $values['kra'],
        'kra_type' => $values['kra_type'],
        'kra_weightage' => $values['kra_weightage'],
      ])
      ->execute();

    $this->messenger()->addStatus($this->t('Score card definition has been added.'));
    $form_state->setRedirect('pms.score_definition_view');
  }

}
