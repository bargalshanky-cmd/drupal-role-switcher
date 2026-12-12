<?php

namespace Drupal\role_switcher_session;

use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\role_switcher_session\Service\RoleSwitcherManager;

/**
 * Lazy builders for the role switcher toolbar tray.
 */
class RoleSwitcherLazyBuilders implements TrustedCallbackInterface {

  use StringTranslationTrait;

  /**
   * Constructs a RoleSwitcherLazyBuilders object.
   *
   * @param \Drupal\Core\Session\AccountProxyInterface $account
   *   The current user.
   * @param \Drupal\role_switcher_session\Service\RoleSwitcherManager $manager
   *   The role switcher manager.
   */
  public function __construct(
    protected AccountProxyInterface $account,
    protected RoleSwitcherManager $manager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks(): array {
    return ['renderToolbarMenu'];
  }

  /**
   * Lazy builder callback for switchable roles in the toolbar tray.
   *
   * @return array
   *   A render array of toolbar menu links.
   */
  public function renderToolbarMenu(): array {
    $account = $this->account->getAccount();
    $options = $this->manager->getSwitchableRoles($account);
    if ($options === []) {
      return [];
    }

    $active = $this->manager->getActiveRole($account);
    $links = [];

    $clear_classes = [
      'toolbar-icon',
      'toolbar-icon-role-switcher-clear',
    ];
    if ($active === NULL) {
      $clear_classes[] = 'is-active';
    }
    $links['clear'] = [
      'title' => $this->t('All my original roles'),
      'url' => Url::fromRoute('role_switcher_session.clear_role', [], [
        'attributes' => ['class' => $clear_classes],
      ]),
    ];

    foreach ($options as $rid => $label) {
      $classes = [
        'toolbar-icon',
        'toolbar-icon-role-switcher-role',
      ];
      if ($active === $rid) {
        $classes[] = 'is-active';
      }
      $links[$rid] = [
        'title' => $label,
        'url' => Url::fromRoute('role_switcher_session.switch_role', ['role' => $rid], [
          'attributes' => ['class' => $classes],
        ]),
      ];
    }

    return [
      '#theme' => 'links__toolbar_role_switcher',
      '#links' => $links,
      '#attributes' => [
        'class' => [
          'toolbar-menu',
          'role-switcher-toolbar-menu',
        ],
      ],
    ];
  }

}