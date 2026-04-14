<?php

namespace Drupal\idestination_handler\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for setting the top user in organisation hierarchy.
 *
 * D7: idestination_handler_top_user_form()
 */
class TopUserForm extends ConfigFormBase {

  protected function getEditableConfigNames(): array {
    return ['idestination_handler.settings'];
  }

  public function getFormId(): string {
    return 'idestination_handler_top_user_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('idestination_handler.settings');

    $form['top_user'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Top User'),
      '#default_value' => $config->get('top_user') ?? '',
      '#maxlength' => 10,
      '#description' => $this->t('UID of the top user in the organisation hierarchy.'),
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('idestination_handler.settings')
      ->set('top_user', $form_state->getValue('top_user'))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
