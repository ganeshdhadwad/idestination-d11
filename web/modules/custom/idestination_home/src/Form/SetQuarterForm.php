<?php

namespace Drupal\idestination_home\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for setting quarterly date range.
 *
 * D7: set_quarter_form()
 */
class SetQuarterForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['idestination_home.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'idestination_home_set_quarter_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('idestination_home.settings');

    $form['set_start_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Start Date'),
      '#default_value' => $config->get('set_start_date') ?? '',
    ];

    $form['set_end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('End Date'),
      '#default_value' => $config->get('set_end_date') ?? '',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('idestination_home.settings')
      ->set('set_start_date', $form_state->getValue('set_start_date'))
      ->set('set_end_date', $form_state->getValue('set_end_date'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
