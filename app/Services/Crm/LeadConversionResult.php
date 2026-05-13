<?php

namespace App\Services\Crm;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Opportunity;

class LeadConversionResult
{
    public function __construct(
        public Account $account,
        public Contact $contact,
        public ?Opportunity $opportunity = null,
    ) {
    }
}

