<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Batch;
use App\Models\ConditionLog;
use App\Models\FruitType;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\SupportMessage;
use App\Models\SupportRequest;
use App\Models\User;
use App\Models\WasteRecord;
use App\Services\SpoilageService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    private array $types = [];

    public function run(): void
    {
        foreach ([
            'require_approval' => '1', 'default_warn_days' => '2', 'default_critical_days' => '1',
            'admin_notify_registrations' => '1', 'admin_notify_support' => '1', 'admin_notify_weekly' => '0',
        ] as $k => $v) {
            Setting::put($k, $v);
        }

        $admin = User::create([
            'name' => 'System Administrator', 'email' => 'admin@freshcycle.com', 'password' => 'Admin@123',
            'role' => 'admin', 'contact_number' => '09123456789', 'status' => 'active', 'last_login_at' => now()->subHour(),
        ]);

        foreach (['Mango' => 5, 'Banana' => 3, 'Apple' => 7, 'Orange' => 7, 'Lanzones' => 7, 'Grapes' => 5, 'Strawberry' => 2] as $name => $days) {
            $this->types[$name] = FruitType::create(['name' => $name, 'default_shelf_life_days' => $days, 'default_unit' => $name === 'Strawberry' ? 'pack' : 'kg']);
        }

        // ---------- Demo vendor with realistic data (quantities are in kilograms)
        $mia = $this->vendor('Mia Cruz', "Mia's Fruit Stall", 'mia.cruz@gmail.com', 'Mia@12345', '09175651438', 'active', 40, now()->subHours(2));
        //            fruit        ago qty shelf condition       today earlier waste
        $this->batch($mia, 'Orange',   3, 20, 7, 'Fresh',         8,  0, 0, '10:32');
        $this->batch($mia, 'Mango',    4, 15, 5, 'Ripe',          4,  8, 0, '10:15');
        $this->batch($mia, 'Banana',   4, 18, 5, 'Slightly Ripe', 6,  3, 0, '09:48');
        $this->batch($mia, 'Apple',    5, 20, 7, 'Damaged',       0,  3, 3);
        $this->batch($mia, 'Lanzones', 1, 28, 7, 'Fresh',        10,  0, 0, '09:20');
        $this->batch($mia, 'Grapes',   2, 12, 5, 'Fresh',         0,  2, 0);
        // earlier deliveries (already sold out) so the reports and purchasing tips have history
        $this->batch($mia, 'Banana',  17, 25, 5, 'Fresh',         0, 19, 6);
        $this->batch($mia, 'Mango',   18, 20, 5, 'Fresh',         0, 20, 0);
        $this->batch($mia, 'Apple',   16, 18, 7, 'Fresh',         0, 14, 4);
        $this->batch($mia, 'Mango',   11, 25, 5, 'Fresh',         0, 25, 0);
        $this->batch($mia, 'Banana',  10, 30, 5, 'Overripe',      0, 17, 13);
        $this->batch($mia, 'Apple',    9, 20, 7, 'Fresh',         0, 12, 8);
        $this->batch($mia, 'Orange',   8, 20, 7, 'Fresh',         0, 17, 3);

        // ---------- Other vendors
        $nena = $this->vendor('Nena Santos', "Nena's Prutas", 'nena@gmail.com', 'Vendor@123', '09171112222', 'pending', 1);
        $ben = $this->vendor('Ben Lopez', "Ben's Fruit Stand", 'ben.l@gmail.com', 'Vendor@123', '09173334444', 'pending', 2);
        $rosa = $this->vendor('Rosa Reyes', 'Aling Rosa Fruits', 'rosa@gmail.com', 'Vendor@123', '09175556666', 'suspended', 70, now()->subDays(20));
        $rosa->update(['status_reason' => 'Suspicious activity']);
        $lito = $this->vendor('Lito Ramos', "Lito's Prutas", 'lito@gmail.com', 'Vendor@123', '09177778888', 'active', 25, now()->subDays(3));
        $this->vendor('Ana Dela Cruz', "Ana's Fresh Fruits", 'ana@gmail.com', 'Vendor@123', '09179990000', 'active', 50, now()->subDays(1));
        $this->vendor('Jun Bautista', 'Kuya Jun Fruits', 'jun@gmail.com', 'Vendor@123', '09170001111', 'active', 5, now()->subHours(9));

        $this->batch($lito, 'Banana', 12, 20, 5, 'Fresh', 0, 12, 8);
        $this->batch($lito, 'Mango', 10, 15, 5, 'Fresh', 0, 15, 0);
        $this->batch($lito, 'Strawberry', 1, 6, 2, 'Fresh', 0, 2, 0, '10:00', 'pack');

        // ---------- Support requests
        $r1 = $this->ticket($mia, 'Wrong shelf life shown', 'Wrong data', 'replied', now()->subDay(), true);
        $this->message($r1, $mia, false, 'The shelf life of my mango batch shows 3 days but it should be 5.', now()->subDay());
        $this->message($r1, $admin, true, 'Thanks! We updated the default mango shelf life to 5 days. Please check your batch again.', now()->subHours(3));
        $r2 = $this->ticket($mia, 'Forgot password', 'Login problem', 'resolved', now()->subDays(20), false);
        $this->message($r2, $mia, false, 'I forgot my password and cannot log in.', now()->subDays(20));
        $this->message($r2, $admin, true, 'We reset it for you. Please log in with the temporary password and choose a new one.', now()->subDays(20)->addHour());
        $r3 = $this->ticket($lito, "Can't see my batches", 'Bug or error', 'open', now()->subHours(2), false);
        $this->message($r3, $lito, false, 'My new batch is not showing in Fruit Inventory after I added it.', now()->subHours(2));

        // ---------- Notifications
        SpoilageService::sync($mia);
        AppNotification::create(['user_id' => $mia->id, 'type' => 'support', 'message' => 'Admin replied to your support request', 'link' => route('vendor.support', [], false)]);
        AppNotification::create(['user_id' => $mia->id, 'type' => 'report', 'message' => 'Your weekly waste report is ready', 'link' => route('vendor.reports', [], false), 'read_at' => now()]);
        AppNotification::create(['user_id' => $admin->id, 'type' => 'user', 'message' => "New registration: Nena's Prutas", 'link' => route('admin.vendors.index', ['status' => 'pending'], false)]);
        AppNotification::create(['user_id' => $admin->id, 'type' => 'support', 'message' => "New support request from Lito's Prutas", 'link' => route('admin.support', ['id' => $r3->id], false)]);
        AppNotification::create(['user_id' => $admin->id, 'type' => 'user', 'message' => "New registration: Ben's Fruit Stand", 'link' => route('admin.vendors.index', ['status' => 'pending'], false), 'read_at' => now()]);

        // ---------- Activity log
        $this->log($mia, 'Logged in', now()->subHours(2));
        $this->log($admin, "Approved Ana's Fresh Fruits", now()->subDays(2));
        $this->log($admin, 'Reset password for Mia Cruz', now()->subDays(20));
        $this->log($admin, 'Suspended Aling Rosa Fruits', now()->subDays(20)->subHours(3));
        $this->log($lito, 'Sent a support request', now()->subHours(2));
        $this->log($nena, 'Registered a new account', now()->subDay());
        $this->log($ben, 'Registered a new account', now()->subDays(2));
    }

    private function vendor(string $name, string $stall, string $email, string $pass, string $phone, string $status, int $createdDaysAgo, ?Carbon $lastLogin = null): User
    {
        $u = User::create([
            'name' => $name, 'stall_name' => $stall, 'email' => $email, 'password' => $pass, 'role' => 'vendor',
            'contact_number' => $phone, 'status' => $status, 'last_login_at' => $lastLogin,
        ]);
        $u->forceFill(['created_at' => now()->subDays($createdDaysAgo), 'updated_at' => now()->subDays($createdDaysAgo)])->save();

        return $u;
    }

    /** Creates a batch plus its sales and waste history so the remaining stock adds up. */
    private function batch(User $u, string $fruit, int $daysAgo, float $qty, int $shelf, string $cond, float $soldToday, float $soldEarlier, float $waste, string $todayAt = '10:00', string $unit = 'kg'): Batch
    {
        $received = today()->subDays($daysAgo);
        $b = Batch::create([
            'user_id' => $u->id, 'fruit_type_id' => $this->types[$fruit]->id,
            'batch_no' => ((int) Batch::where('user_id', $u->id)->max('batch_no')) + 1,
            'quantity_received' => $qty, 'quantity_remaining' => $qty,
            'date_received' => $received, 'shelf_life_days' => $shelf,
            'expected_spoilage_date' => $received->copy()->addDays($shelf), 'condition' => $cond, 'unit' => $unit,
        ]);

        $first = $received->copy()->setTime(7, 30);
        DB::table('condition_logs')->insert(['batch_id' => $b->id, 'condition' => 'Fresh', 'note' => 'Batch received', 'created_at' => $first, 'updated_at' => $first]);
        if ($cond !== 'Fresh') {
            $later = $received->copy()->addDays(min($daysAgo, 2))->setTime(8, 0);
            DB::table('condition_logs')->insert(['batch_id' => $b->id, 'condition' => $cond, 'note' => null, 'created_at' => $later, 'updated_at' => $later]);
        }

        $remaining = $qty;
        $sell = function (float $kg, Carbon $at) use (&$remaining, $u, $b) {
            $kg = min($kg, $remaining);
            if ($kg <= 0) {
                return;
            }
            $remaining = round($remaining - $kg, 2);
            Sale::create(['user_id' => $u->id, 'batch_id' => $b->id, 'quantity_kg' => $kg, 'remaining_after' => $remaining, 'sold_at' => $at]);
        };

        if ($soldEarlier > 0) {
            $chunks = (int) max(1, ceil($soldEarlier / 3));
            $left = $soldEarlier;
            for ($i = 0; $i < $chunks; $i++) {
                $kg = $i === $chunks - 1 ? $left : 3;
                $left -= $kg;
                $day = $daysAgo > 0 ? $received->copy()->addDays($i % $daysAgo) : today();
                $sell($kg, $day->setTime(9 + ($i % 8), 10));
            }
        }
        if ($soldToday > 0) {
            [$h, $m] = array_map('intval', explode(':', $todayAt));
            $sell($soldToday, today()->setTime($h, $m));
        }
        if ($waste > 0) {
            $kg = min($waste, $remaining);
            $remaining = round($remaining - $kg, 2);
            $at = $received->copy()->addDays(min($shelf, max($daysAgo - 1, 0)))->setTime(18, 0);
            WasteRecord::create([
                'user_id' => $u->id, 'batch_id' => $b->id, 'quantity_kg' => $kg, 'remaining_after' => $remaining,
                'reason' => $cond === 'Damaged' ? 'Bruised / moldy' : 'Overripe', 'wasted_at' => $at,
            ]);
        }
        $b->update(['quantity_remaining' => $remaining]);

        return $b;
    }

    private function ticket(User $u, string $subject, string $category, string $status, Carbon $at, bool $unread): SupportRequest
    {
        $r = SupportRequest::create(['user_id' => $u->id, 'category' => $category, 'subject' => $subject, 'status' => $status, 'vendor_unread' => $unread]);
        $r->forceFill(['created_at' => $at, 'updated_at' => $at->copy()->addHours(2)])->save();

        return $r;
    }

    private function message(SupportRequest $r, User $by, bool $isAdmin, string $body, Carbon $at): void
    {
        $m = SupportMessage::create(['support_request_id' => $r->id, 'user_id' => $by->id, 'is_admin' => $isAdmin, 'body' => $body]);
        $m->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
    }

    private function log(User $u, string $action, Carbon $at): void
    {
        $l = ActivityLog::create(['user_id' => $u->id, 'user_name' => $u->name, 'role' => $u->role, 'action' => $action]);
        $l->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
    }
}
