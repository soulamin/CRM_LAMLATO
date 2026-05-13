<?php

namespace App\Services\Crm;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

class LeadConversionService
{
    public function convert(Lead $lead, bool $createOpportunity = false): LeadConversionResult
    {
        if ($lead->isConverted()) {
            throw new RuntimeException('Este lead já foi convertido.');
        }

        $userId = Auth::id();
        if (! $userId) {
            throw new RuntimeException('Usuário não autenticado.');
        }

        $account = $this->resolveAccount($lead, $userId);
        $contact = $this->resolveContact($lead, $account, $userId);

        $opportunity = null;
        if ($createOpportunity) {
            $opportunity = $this->createOpportunity($lead, $account, $contact, $userId);
        }

        $lead->account_id = $account->id;
        $lead->status = 'converted';
        $lead->converted_account_id = $account->id;
        $lead->converted_contact_id = $contact->id;
        $lead->converted_at = now();
        $lead->score = $lead->calculateScore();
        $lead->updated_by = $userId;
        $lead->save();

        $this->createOnboardingTasks($account, $userId);

        return new LeadConversionResult($account, $contact, $opportunity);
    }

    private function resolveAccount(Lead $lead, int $userId): Account
    {
        if ($lead->account_id) {
            return Account::query()->visibleTo(Auth::user())->findOrFail($lead->account_id);
        }

        $accountName = trim((string) ($lead->company ?: $lead->display_name));
        if ($accountName === '') {
            $accountName = 'Cliente';
        }

        $existing = Account::query()
            ->visibleTo(Auth::user())
            ->where('name', $accountName)
            ->orderBy('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $account = new Account([
            'name' => $accountName,
            'phone' => $lead->phone,
        ]);
        $account->owner_id = $userId;
        $account->created_by = $userId;
        $account->updated_by = $userId;
        $account->save();

        return $account;
    }

    private function resolveContact(Lead $lead, Account $account, int $userId): Contact
    {
        $email = trim((string) ($lead->email ?? ''));
        if ($email !== '') {
            $existing = Contact::query()
                ->where('account_id', $account->id)
                ->where('email', $email)
                ->orderBy('id')
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $contact = new Contact([
            'account_id' => $account->id,
            'first_name' => $lead->first_name,
            'last_name' => $lead->last_name,
            'email' => $lead->email,
            'phone' => $lead->phone,
        ]);
        $contact->owner_id = $userId;
        $contact->created_by = $userId;
        $contact->updated_by = $userId;
        $contact->save();

        return $contact;
    }

    private function createOpportunity(Lead $lead, Account $account, Contact $contact, int $userId): Opportunity
    {
        $base = trim((string) $lead->display_name);
        if ($base === '') {
            $base = $account->name;
        }

        $name = 'Oportunidade - '.$base;
        $name = Str::limit($name, 255, '');

        $opportunity = new Opportunity([
            'name' => $name,
            'account_id' => $account->id,
            'primary_contact_id' => $contact->id,
            'amount' => null,
            'stage' => 'prospecting',
            'probability' => Opportunity::STAGE_DEFAULT_PROBABILITY['prospecting'] ?? 10,
            'close_date' => now()->addWeeks(2)->toDateString(),
        ]);
        $opportunity->owner_id = $userId;
        $opportunity->created_by = $userId;
        $opportunity->updated_by = $userId;
        $opportunity->normalizeStageAttributes();
        $opportunity->save();

        return $opportunity;
    }

    private function createOnboardingTasks(Account $account, int $userId): void
    {
        Task::query()->create([
            'taskable_type' => Account::class,
            'taskable_id' => $account->id,
            'title' => 'Onboarding do cliente',
            'description' => 'Revisar contexto do lead e definir próximos passos.',
            'due_at' => now()->addDay(),
            'status' => 'open',
            'priority' => 'high',
            'assigned_to' => $userId,
            'created_by' => $userId,
        ]);

        Task::query()->create([
            'taskable_type' => Account::class,
            'taskable_id' => $account->id,
            'title' => 'Agendar próxima interação',
            'description' => 'Agendar ligação/reunião de alinhamento com o cliente.',
            'due_at' => now()->addDays(3),
            'status' => 'open',
            'priority' => 'medium',
            'assigned_to' => $userId,
            'created_by' => $userId,
        ]);
    }
}
