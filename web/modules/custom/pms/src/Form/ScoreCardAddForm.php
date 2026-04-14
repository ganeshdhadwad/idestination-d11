<?php

namespace Drupal\pms\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for adding a score card.
 *
 * D7: score_card_add_form()
 */
class ScoreCardAddForm extends FormBase {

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
    return 'pms_score_card_add_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['score_card'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Add Score Card'),
    ];

    $form['score_card']['score_card_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Score Card Code'),
      '#required' => TRUE,
      '#maxlength' => 50,
    ];

    $form['score_card']['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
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
    $this->database->insert('score_card')
      ->fields([
        'score_card_code' => $form_state->getValue('score_card_code'),
        'description' => $form_state->getValue('description'),
      ])
      ->execute();

    $this->messenger()->addStatus($this->t('Score card has been added.'));
    $form_state->setRedirect('pms.score_card_view');
  }

}
