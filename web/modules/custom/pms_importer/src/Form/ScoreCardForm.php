<?php

namespace Drupal\pms_importer\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Messenger\MessengerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for importing score card CSV data.
 */
class ScoreCardForm extends FormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ScoreCardForm object.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'score_card_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['csvfile'] = [
      '#title' => $this->t('Import Score Card CSV File'),
      '#type' => 'file',
      '#description' => $this->t('Select a CSV file from your local system.'),
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Score Card Import'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $validators = ['file_validate_extensions' => ['csv']];
    $file = file_save_upload('csvfile', $validators, 'public://', 0);

    if ($file) {
      $form_state->set('csvupload', $file->getFileUri());
    }
    else {
      $form_state->setErrorByName('csvfile', $this->t('Unable to upload file.'));
      return;
    }

    $filepath = $form_state->get('csvupload');
    if ($handle = fopen($filepath, 'r')) {
      $line = fgetcsv($handle, 4096);
      if ($line && count($line) != 4) {
        $form_state->setErrorByName('csvfile', $this->t('This file has the incorrect number of columns. Expecting 4.'));
      }
      fclose($handle);
    }
    else {
      $form_state->setErrorByName('csvfile', $this->t('Unable to read uploaded file @filepath.', ['@filepath' => $filepath]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $filepath = $form_state->get('csvupload');

    if ($handle = fopen($filepath, 'r')) {
      // Skip header row.
      fgetcsv($handle, 4096);

      while ($line = fgetcsv($handle, 4096)) {
        $score_name = $line[0];
        $score_period = $line[1];
        $score_loc = $line[2];
        $score_dept = $line[3];

        // Check if record already exists.
        $exists = $this->database->select('score_card', 'sc')
          ->fields('sc', ['id'])
          ->condition('score_card_name', $score_name)
          ->condition('score_card_period', $score_period)
          ->execute()
          ->fetchAssoc();

        if (!$exists) {
          $this->database->insert('score_card')
            ->fields([
              'score_card_name' => $score_name,
              'score_card_period' => $score_period,
              'score_card_location' => $score_loc,
              'score_card_dept' => $score_dept,
            ])
            ->execute();
        }
      }
      fclose($handle);
    }

    $this->messenger()->addStatus($this->t('The CSV import has been completed.'));
  }

}
