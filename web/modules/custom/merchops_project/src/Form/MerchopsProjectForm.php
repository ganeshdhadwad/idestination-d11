<?php

namespace Drupal\merchops_project\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for MerchOps project department display settings.
 */
class MerchopsProjectForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['merchops_project.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'merchops_project_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('merchops_project.settings');
    $department_names = $this->getDepartmentNames();

    $form['select_department_merchops_task'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select department'),
      '#options' => $department_names,
      '#default_value' => $config->get('select_department_merchops_task') ?? [],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('merchops_project.settings')
      ->set('select_department_merchops_task', $form_state->getValue('select_department_merchops_task'))
      ->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Get department names from taxonomy.
   */
  protected function getDepartmentNames() {
    $departments = [];
    $database = \Drupal::database();
    $query = $database->select('users_field_data', 'u');
    $query->distinct();
    $query->leftJoin('user__field_department', 'fd', 'fd.entity_id = u.uid');
    $query->leftJoin('taxonomy_term_field_data', 'ttd', 'ttd.tid = fd.field_department_target_id');
    $query->fields('ttd', ['name']);
    $result = $query->execute()->fetchCol();
    foreach (array_filter($result) as $value) {
      $departments[$value] = $value;
    }
    return $departments;
  }

}
