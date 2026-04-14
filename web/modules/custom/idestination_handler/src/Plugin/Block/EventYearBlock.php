<?php

namespace Drupal\idestination_handler\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Provides the Event Year Block (sidebar).
 *
 * D7: event_trial block in hook_block_info/view()
 *
 * @Block(
 *   id = "idestination_handler_event_year_block",
 *   admin_label = @Translation("Event Year Block"),
 *   category = @Translation("iDestination"),
 * )
 */
class EventYearBlock extends BlockBase implements ContainerFactoryPluginInterface {

  protected Connection $database;
  protected RequestStack $requestStack;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, Connection $database, RequestStack $request_stack) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->database = $database;
    $this->requestStack = $request_stack;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('database'),
      $container->get('request_stack'),
    );
  }

  public function build(): array {
    $request = $this->requestStack->getCurrentRequest();
    $current_path = $request->getPathInfo();

    // Only show on event pages.
    if (!str_contains($current_path, '/all_events') && !str_contains($current_path, '/all-year-events')) {
      return [];
    }

    // TODO: Migrate the full event year sidebar logic from D7.
    // D7 version queried events by type and year to build a sidebar
    // with year-based filtering and thumbnails.

    return [
      '#markup' => '<div class="event-year-sidebar">'
        . '<p>' . $this->t('Recent Events') . '</p>'
        . '</div>',
      '#cache' => [
        'contexts' => ['url.path', 'url.query_args'],
      ],
    ];
  }

}
