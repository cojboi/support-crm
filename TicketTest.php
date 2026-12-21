<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['staff.token' => 'testing-only']);
    }

    public function test_requires_staff_token(): void
    {
        $this->getJson('/api/tickets')->assertUnauthorized();
    }

    public function test_lifecycle_and_conflicts(): void
    {
        $this->withToken('testing-only');
        $id = $this->postJson('/api/tickets', [
            'customer' => 'Sample', 'subject' => 'Receipt missing', 'priority' => 'urgent',
        ])->assertCreated()->assertJsonPath('state','open')->json('id');
        $url = "/api/tickets/$id";
        $this->patchJson($url,['version'=>1,'state'=>'resolved'])->assertStatus(409);
        $this->patchJson($url,['version'=>1,'state'=>'assigned'])->assertUnprocessable();
        $this->patchJson($url,['version'=>1,'state'=>'assigned','agent'=>'Ada'])->assertOk();
        $this->patchJson($url,['version'=>1,'state'=>'resolved'])->assertStatus(409);
        $this->patchJson($url,['version'=>2,'state'=>'resolved'])->assertOk();
        $this->patchJson($url,['version'=>3,'state'=>'open'])->assertJsonPath('agent',null);
        $this->getJson($url)->assertJsonPath('version',4);
        $this->getJson('/api/tickets?priority=urgent')->assertJsonPath('total',1);
        $this->getJson('/api/tickets?priority=normal')->assertJsonPath('total',0);
    }

    public function test_validation_and_missing_ticket(): void
    {
        $this->withToken('testing-only');
        $this->postJson('/api/tickets',[])->assertUnprocessable();
        $this->getJson('/api/tickets/99')->assertNotFound();
    }
}
