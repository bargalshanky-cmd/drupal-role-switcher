<?php

declare(strict_types=1);

namespace Drupal\Tests\role_switcher_session\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\role_switcher_session\Service\RoleSwitcherManager;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests permission checks on the user entity while a role is switched.
 *
 * @group role_switcher_session
 */
#[Group('role_switcher_session')]
#[RunTestsInSeparateProcesses]
class RoleSwitcherPermissionsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'role_switcher_session',
  ];

  /**
   * Tests that a user entity check keeps the cache context of the active role.
   */
  public function testUserEntityCheckKeepsPermissionsContext(): void {
    $this->installEntitySchema('user');
    Role::create(['id' => 'editor', 'label' => 'Editor'])
      ->grantPermission('access content')
      ->save();
    Role::create(['id' => 'manager', 'label' => 'Manager'])
      ->grantPermission('access user profiles')
      ->save();
    // User 1 may be a super user, so use another one.
    $user = User::create(['uid' => 2, 'name' => 'both', 'roles' => ['editor', 'manager']]);
    $user->save();
    $this->container->get('current_user')->setAccount($user);

    $session = $this->container->get('request_stack')->getCurrentRequest()->getSession();
    $context = $this->container->get('cache_context.user.permissions');

    $session->set(RoleSwitcherManager::SESSION_KEY, 'editor');
    $this->assertTrue($user->hasPermission('access content'));
    $this->assertFalse($user->hasPermission('access user profiles'));
    $editor_context = $context->getContext();

    // The hash is cached per user for the duration of a request.
    $bin = $this->container->has('cache.memory') ? 'cache.memory' : 'cache.static';
    $this->container->get($bin)->deleteAll();
    $session->set(RoleSwitcherManager::SESSION_KEY, 'manager');
    $this->assertFalse($user->hasPermission('access content'));
    $this->assertTrue($user->hasPermission('access user profiles'));
    $this->assertNotSame($editor_context, $context->getContext());
  }

}
