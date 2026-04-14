<?php

namespace Drupal\pms\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for editing a score card.
 *
 * D7: score_card_table_edit_form()
 */
class ScoreCardEditForm extends FormBase {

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
    return 'pms_score_card_edit_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?string $id = NULL): array {
    $record = $this->database->select('score_card', 'sc')
      ->fields('sc')
      ->condition('id', $id)
      ->execute()
      ->fetchObject();

    $form['id'] = [
      '#type' => 'hidden',
      '#value' => $id,
    ];

    $form['score_card'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Edit Score Card'),
    ];

    $form['score_card']['score_card_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Score Card Code'),
      '#required' => TRUE,
      '#default_value' => $record->score_card_code ?? '',
      '#maxlength' => 50,
    ];

    $form['score_card']['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#default_value' => $record->description ?? '',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Update'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->database->update('score_card')
      ->fields([
        'score_card_code' => $form_state->getValue('score_card_code'),
        'description' => $form_state->getValue('description'),
      ])
      ->condition('id', $form_state->getValue('id'))
      ->execute();

    $this->messenger()->addStatus($this->t('Score card has been updated.'));
    $form_state->setRedirect('pms.score_card_view');
  }

}
