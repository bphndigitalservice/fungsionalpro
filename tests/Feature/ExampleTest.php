<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Guest requests to `/` redirect to the Filament login page.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(Filament::getLoginUrl());
    }
}
