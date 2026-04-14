<?php

namespace Drupal\idestination_handler\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for Todays Special mail settings.
 *
 * D7: todays_special_form()
 */
class TodaysSpecialConfigForm extends ConfigFormBase {

  protected function getEditableConfigNames(): array {
    return ['idestination_handler.settings'];
  }

  public function getFormId(): string {
    return 'idestination_handler_todays_special_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('idestination_handler.settings');

    $form['todays_special_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Mode'),
      '#default_value' => $config->get('todays_special_mode') ?? 'live',
      '#options' => [
        'live' => $this->t('Live'),
        'test' => $this->t('Test'),
      ],
      '#description' => $this->t('Choose between Live and Test mode.'),
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('idestination_handler.settings')
      ->set('todays_special_mode', $form_state->getValue('todays_special_mode'))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
