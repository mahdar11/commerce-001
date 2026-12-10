<?php

namespace Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Integrasi JNE dan Xendit harus selalu di-fake; request nyata dilarang.
        Http::preventStrayRequests();
        Model::shouldBeStrict();
    }
}
