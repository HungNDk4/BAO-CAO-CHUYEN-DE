<?php

use App\Services\MaisonLoyaltyService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Webkul\Customer\Repositories\CustomerRepository;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();
Artisan::command('maison:sync-loyalty', function (
    CustomerRepository $customers,
    MaisonLoyaltyService $loyalty
) {
    $changed = 0;
    $customers->with('group')->chunkById(100, function ($batch) use ($loyalty, &$changed) {
        foreach ($batch as $customer) {
            if ($loyalty->evaluateCustomer($customer)['transition'] !== 'unchanged') {
                $changed++;
            }
        }
    });
    $this->info((string) $changed);
})->daily()->withoutOverlapping();
