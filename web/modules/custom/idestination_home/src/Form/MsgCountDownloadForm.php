<?php

namespace Drupal\idestination_home\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form for downloading message counts.
 *
 * D7: msg_count_download_form()
 */
class MsgCountDownloadForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'idestination_home_msg_count_download_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['description'] = [
      '#markup' => '<p>' . $this->t('Download message count data for reporting.') . '</p>',
    ];

    $form['date_range'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Date Range'),
    ];

    $form['date_range']['start_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Start Date'),
      '#required' => TRUE,
    ];

    $form['date_range']['end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('End Date'),
      '#required' => TRUE,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Download'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // TODO: Migrate message count download/export logic.
    $this->messenger()->addStatus($this->t('Download initiated.'));
  }

}
