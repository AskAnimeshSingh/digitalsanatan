<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** A browser gets a new session when someone else signs in; give tests the same. */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $this->app['session']->flush();

        return parent::actingAs($user, $guard);
    }
}
