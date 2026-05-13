<?php

namespace Tests\Feature\Crm;

use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CrmVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_open_other_users_lead_show_page(): void
    {
        $permission = Permission::findOrCreate('crm.access', 'web');

        $owner = User::factory()->create();
        $owner->givePermissionTo($permission);

        $viewer = User::factory()->create();
        $viewer->givePermissionTo($permission);

        $lead = Lead::query()->create([
            'first_name' => 'Bea',
            'last_name' => 'Owner',
            'email' => 'bea@owner.test',
            'status' => 'new',
            'score' => 0,
            'owner_id' => $owner->id,
            'created_by' => $owner->id,
            'updated_by' => $owner->id,
        ]);

        $this->actingAs($viewer);

        $this->get(route('crm.leads.show', ['lead' => $lead->id]))->assertNotFound();
    }

    public function test_user_cannot_open_other_users_opportunity_show_page(): void
    {
        $permission = Permission::findOrCreate('crm.access', 'web');

        $owner = User::factory()->create();
        $owner->givePermissionTo($permission);

        $viewer = User::factory()->create();
        $viewer->givePermissionTo($permission);

        $opportunity = Opportunity::query()->create([
            'name' => 'Opp secreta',
            'stage' => 'prospecting',
            'probability' => 10,
            'owner_id' => $owner->id,
            'created_by' => $owner->id,
            'updated_by' => $owner->id,
        ]);

        $this->actingAs($viewer);

        $this->get(route('crm.opportunities.show', ['opportunity' => $opportunity->id]))->assertNotFound();
    }
}

