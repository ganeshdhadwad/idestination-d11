<?php

namespace Drupal\drupal_to_slack\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for Drupal to Slack integration.
 */
class SlackConfigurationForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['drupal_to_slack.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'drupal_to_slack_configuration_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('drupal_to_slack.settings');

    $form['drupal_to_slack_incoming_webhook_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Incoming webhook URL'),
      '#description' => $this->t('Enter incoming webhook URL from Slack account.'),
      '#default_value' => $config->get('drupal_to_slack_incoming_webhook_url') ?? '',
      '#maxlength' => 512,
    ];

    $form['drupal_to_slack_channel_for_message'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Slack channel'),
      '#description' => $this->t('Enter Slack channel for notification.'),
      '#default_value' => $config->get('drupal_to_slack_channel_for_message') ?? '',
    ];

    // Get all content types.
    $node_types = \Drupal::entityTypeManager()->getStorage('node_type')->loadMultiple();
    $options = [];
    foreach ($node_types as $type) {
      $options[$type->id()] = $type->label();
    }

    $form['node_to_notify_on_slack'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Content type to notify on Slack'),
      '#options' => $options,
      '#default_value' => $config->get('node_to_notify_on_slack') ?? [],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('drupal_to_slack.settings')
      ->set('drupal_to_slack_incoming_webhook_url', $form_state->getValue('drupal_to_slack_incoming_webhook_url'))
      ->set('drupal_to_slack_channel_for_message', $form_state->getValue('drupal_to_slack_channel_for_message'))
      ->set('node_to_notify_on_slack', $form_state->getValue('node_to_notify_on_slack'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
