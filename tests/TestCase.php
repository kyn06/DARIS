<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Tests that exercise the Terms & Privacy acknowledgment turn this on; others sign in without it. */
    protected bool $enforceTermsAcknowledgment = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (!$this->enforceTermsAcknowledgment) {
            config(['daris.terms_version' => '']);
        }
    }
}
