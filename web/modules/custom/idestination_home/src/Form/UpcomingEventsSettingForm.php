<?php

namespace Drupal\idestination_home\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\taxonomy\Entity\Term;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration form for upcoming events settings.
 *
 * D7: upcoming_events_setting_form()
 */
class UpcomingEventsSettingForm extends ConfigFormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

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
    return 'idestination_home_upcoming_events_setting_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('idestination_home.settings');

    // Load event_type vocabulary terms.
    $terms_array = [];
    $vocabulary_storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $terms = $vocabulary_storage->loadTree('event_type');
    foreach ($terms as $term) {
      $terms_array[$term->tid] = $term->name;
    }

    $default_values = $config->get('select_event_type') ?? [];

    $form['select_event_type'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select Event Type'),
      '#options' => $terms_array,
      '#default_value' => array_filter($default_values),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('idestination_home.settings')
      ->set('select_event_type', $form_state->getValue('select_event_type'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
