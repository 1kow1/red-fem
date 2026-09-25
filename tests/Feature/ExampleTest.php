<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * O endpoint de health do Laravel responde 200.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/up')->assertStatus(200);
    }
}
