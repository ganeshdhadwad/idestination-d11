<?php

namespace Drupal\pms\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirmation form for deleting a score card definition.
 *
 * D7: score_card_definition_delete_confirm()
 */
class ScoreCardDefinitionDeleteForm extends ConfirmFormBase {

  protected Connection $database;
  protected string $id;

  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    return $instance;
  }

  public function getFormId(): string {
    return 'pms_score_card_definition_delete_form';
  }

  public function getQuestion() {
    return $this->t('Are you sure you want to delete this score card definition?');
  }

  public function getCancelUrl() {
    return new Url('pms.score_definition_view');
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?string $id = NULL): array {
    $this->id = $id;
    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->database->delete('score_card_definition')
      ->condition('id', $this->id)
      ->execute();
    $this->messenger()->addStatus($this->t('Score card definition has been deleted.'));
    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
