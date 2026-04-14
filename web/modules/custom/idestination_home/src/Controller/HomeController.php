<?php

namespace Drupal\idestination_home\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Controller for iDestination Home module page callbacks.
 */
class HomeController extends ControllerBase {

  /**
   * The database connection.
   */
  protected Connection $database;

  /**
   * The request stack.
   */
  protected RequestStack $requestStack;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->database = $container->get('database');
    $instance->requestStack = $container->get('request_stack');
    return $instance;
  }

  /**
   * Page callback for sent/received messages (Thank you / Sorry / Appreciation).
   *
   * D7: get_sent_message_details()
   */
  public function sentReceiveMsg(): array {
    $config = $this->config('idestination_home.settings');
    $start_date = $config->get('set_start_date') ?? '';
    $end_date = $config->get('set_end_date') ?? '';

    $build = [];
    $build['create_link'] = [
      '#type' => 'link',
      '#title' => $this->t('Thank / apologize / appreciate someone'),
      '#url' => Url::fromUserInput('/messages/new'),
      '#attributes' => ['class' => ['btn']],
    ];
    $build['info'] = [
      '#markup' => '<div class="msg-notes">Send your messages for this quarter from <span class="msg-date">'
        . $start_date . '</span> to <span class="msg-date">' . $end_date . '</span>.</div>',
    ];

    // TODO: Query private messages and build table of sent/received counts.
    // The D7 version queried pm_index and pm_message tables.
    $build['table'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Name'),
        $this->t('Sent Messages'),
        $this->t('Received Messages'),
      ],
      '#rows' => [],
      '#empty' => $this->t('No messages found for this quarter.'),
    ];

    return $build;
  }

  /**
   * Page callback for iCount login page.
   *
   * D7: icount_loggedin_page()
   */
  public function icountLoginPage(): array {
    $base_url = $this->requestStack->getCurrentRequest()->getSchemeAndHttpHost();
    return [
      '#markup' => '<div class="icount-loggedin">To give your anonymous feedbacks/ideas/suggestions/complaints <a class="btn" id="icount-btn" href="'
        . $base_url . '/user/logout?redirect=true"> Click Here </a></div>',
    ];
  }

  /**
   * Page callback for user iCount logout.
   *
   * D7: user_icount_logout()
   */
  public function userIcountLogout(): array {
    // In D11, user logout is handled by core's user.logout route.
    // This page may redirect or show a message.
    return [
      '#markup' => '<div class="icount-logout">' . $this->t('You have been logged out.') . '</div>',
    ];
  }

  /**
   * Page callback for KitKat logout.
   *
   * D7: user_kitkat_logout()
   */
  public function userKitkatLogout(): array {
    $request = $this->requestStack->getCurrentRequest();
    $dept_loc = $request->query->get('title', '');

    // Set cookie for department/location.
    if ($dept_loc) {
      setcookie('my_cookie_key', $dept_loc, time() + 3600, '/');
    }

    $logout_url = Url::fromRoute('user.logout', [], [
      'query' => ['destination' => 'kitkat/form'],
    ])->toString();

    return [
      '#markup' => '<div class="kitkat-logout">To maintain the anonymity of the suggestion/concern, you are requested to logout to proceed.</div>'
        . '<a href="' . $logout_url . '" class="btn kitkat-form-button">Logout to proceed</a>',
    ];
  }

  /**
   * Page callback for iKitkat.
   *
   * D7: ikitkat_callback()
   */
  public function ikitkatCallback(): array {
    $current_user = $this->currentUser();
    $config = $this->config('idestination_home.settings');

    // TODO: Migrate the full iKitkat logic - check department, location,
    // date range, and display appropriate Google Sheets links.
    // The D7 version checked variable_get('select_department') and
    // variable_get('select_location') against user fields.

    $build = [];
    $build['content'] = [
      '#markup' => '<div class="ikitkat-container">'
        . '<div class="col-lg-4 col-md-4 col-sm-4 col-xs-12"><figure>'
        . '<a href="#" class="kitkat-link" target="_blank">Incom + Support</a>'
        . '</figure></div>'
        . '<div class="col-lg-4 col-md-4 col-sm-4 col-xs-12"><figure>'
        . '<a href="#" class="kitkat-link" target="_blank">Operations</a>'
        . '</figure></div>'
        . '<div class="col-lg-4 col-md-4 col-sm-4 col-xs-12"><figure>'
        . '<a href="#" class="kitkat-link" target="_blank">Tech</a>'
        . '</figure></div>'
        . '</div>',
    ];

    return $build;
  }

  /**
   * Page callback for Todays Special (birthdays & anniversaries).
   *
   * D7: todays_special_page()
   */
  public function todaysSpecialPage(): array {
    // TODO: Migrate the birthday/anniversary display logic.
    // The D7 version queried user fields for birthdate and date_of_joining
    // matching today's month/day.
    $build = [];
    $build['content'] = [
      '#markup' => '<div class="todays-special-container">'
        . '<h3>' . $this->t("Today's Birthdays") . '</h3>'
        . '<div class="birthday-list"></div>'
        . '<h3>' . $this->t("Today's Work Anniversaries") . '</h3>'
        . '<div class="anniversary-list"></div>'
        . '</div>',
    ];

    return $build;
  }

  /**
   * Page callback for node like.
   *
   * D7: node_like_callback()
   */
  public function nodeLikeCallback(NodeInterface $node): array {
    $title = $node->getTitle();

    // TODO: Migrate flag integration - query flaggings for 'like' flag on this node.
    // D7 used flag_get_entity_flags('node', $nid, 'like').
    $build = [];
    $build['title'] = [
      '#markup' => '<div class="yes-flag-content-title">' . $title . ' Liked By</div>',
    ];
    $build['table'] = [
      '#type' => 'table',
      '#header' => [$this->t('Name')],
      '#rows' => [],
      '#empty' => $this->t('No likes yet.'),
    ];

    return $build;
  }

  /**
   * Page callback for iConference.
   *
   * D7: iconference_callback()
   */
  public function iconferenceCallback(): array {
    $build = [];
    $build['#attached']['library'][] = 'idestination_home/iconference';

    $rooms = [
      'catalog' => ['Catalog', 'conf.catalog@iksula.com'],
      'warehouse' => ['Warehouse', 'conf.Warehouse@iksula.com'],
      'shoppingcart' => ['Shopping Cart', 'conf.Shoppingcart@iksula.com'],
      'attributes' => ['Attributes', 'conf.Attributes@iksula.com'],
      'sheetal' => ['Sheetal', 'Conference.Sheetal@iksula.com'],
      'checkout' => ['Checkout', 'conf.Checkout@iksula.com'],
      'latency' => ['Latency', 'latency@iksula.com'],
    ];

    $names_html = '';
    $calendars_html = '';
    foreach ($rooms as $key => [$name, $email]) {
      $names_html .= '<div class="' . $key . '-name" data-target="' . $key . '-calender">'
        . '<p class="iconferance-name"><span style="font-size:25px;font-weight:600;color:#cc2129;">' . $name . '</span><br>(Conference Room - Mumbai)</p>'
        . '</div>';
      $encoded_email = urlencode($email);
      $calendars_html .= '<div class="' . $key . '-calender icalendar">'
        . '<p><iframe frameborder="0" height="600" scrolling="no" src="https://calendar.google.com/calendar/embed?showPrint=0&amp;showCalendars=0&amp;height=600&amp;wkst=1&amp;bgcolor=%23FFFFFF&amp;src=' . $encoded_email . '&amp;color=%235229A3&amp;ctz=Asia%2FCalcutta" width="100%"></iframe></p>'
        . '</div>';
    }

    $build['content'] = [
      '#markup' => '<div>'
        . '<div class="conference-room-name">' . $names_html . '</div>'
        . '<div class="conference-room-calender">' . $calendars_html . '</div>'
        . '</div>',
    ];

    return $build;
  }

  /**
   * Page callback for Todays Special cron.
   *
   * D7: todays_special_updated_cron_callback()
   */
  public function todaysSpecialUpdatedCron(): array {
    // TODO: Migrate cron callback logic for sending birthday/anniversary emails.
    return [
      '#markup' => '<div>' . $this->t('Cron task executed.') . '</div>',
    ];
  }

}
