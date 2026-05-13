<?php

namespace Tests\Feature\Crm;

use App\Models\Lead;
use App\Models\User;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\Task;
use App\Services\Crm\LeadConversionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadConversionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_converts_lead_into_account_contact_and_opportunity_and_creates_tasks(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $lead = Lead::query()->create([
            'first_name' => 'Ana',
            'last_name' => 'Silva',
            'company' => 'ACME LTDA',
            'email' => 'ana@acme.test',
            'phone' => '11999999999',
            'status' => 'qualified',
            'score' => 0,
            'owner_id' => $user->id,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $result = app(LeadConversionService::class)->convert($lead, true);

        $this->assertTrue($lead->fresh()->isConverted());
        $this->assertNotNull($lead->fresh()->converted_at);

        $this->assertInstanceOf(Account::class, $result->account);
        $this->assertInstanceOf(Contact::class, $result->contact);
        $this->assertInstanceOf(Opportunity::class, $result->opportunity);

        $this->assertDatabaseHas('accounts', ['id' => $result->account->id, 'name' => 'ACME LTDA']);
        $this->assertDatabaseHas('contacts', ['id' => $result->contact->id, 'account_id' => $result->account->id, 'email' => 'ana@acme.test']);
        $this->assertDatabaseHas('opportunities', ['id' => $result->opportunity->id, 'account_id' => $result->account->id, 'stage' => 'prospecting']);

        $tasks = Task::query()
            ->where('taskable_type', Account::class)
            ->where('taskable_id', $result->account->id)
            ->get();

        $this->assertCount(2, $tasks);
    }
}

