<?php

namespace Drupal\pms\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirmation form for deleting a score card.
 *
 * D7: score_card_table_delete_form()
 */
class ScoreCardDeleteForm extends ConfirmFormBase {

  /**
   * The database connection.
   */
  protected Connection $database;

  /**
   * The score card ID to delete.
   */
  protected string $id;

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
    return 'pms_score_card_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete score card @id?', ['@id' => $this->id]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('pms.score_card_view');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?string $id = NULL): array {
    $this->id = $id;
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->database->delete('score_card')
      ->condition('id', $this->id)
      ->execute();

    $this->messenger()->addStatus($this->t('Score card has been deleted.'));
    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
