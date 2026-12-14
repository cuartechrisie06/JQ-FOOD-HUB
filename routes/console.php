<?php

use App\Models\Order;
use App\Services\OrderNotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('orders:send-balance-reminders', function (OrderNotificationService $notifications) {
    $start = today()->toDateString();
    $end = today()->addDay()->toDateString();

    $orders = Order::with(['user', 'calendar', 'payments'])
        ->whereIn('status', ['Confirmed', 'Preparing', 'Ready', 'Out for Delivery'])
        ->whereHas('calendar', fn ($query) => $query
            ->whereDate('slot_date', '>=', $start)
            ->whereDate('slot_date', '<=', $end))
        ->whereDoesntHave('notifications', fn ($query) => $query->where('type', 'Balance Reminder'))
        ->get();

    $sentCount = 0;
    foreach ($orders as $order) {
        if ($notifications->sendBalanceReminder($order)) {
            $sentCount++;
        }
    }

    $this->info("Sent {$sentCount} balance payment reminder(s).");
})->purpose('Send remaining balance reminders for upcoming orders due today or tomorrow');

Schedule::command('orders:send-balance-reminders')->dailyAt('08:00');
