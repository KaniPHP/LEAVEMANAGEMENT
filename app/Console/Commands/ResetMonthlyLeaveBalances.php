<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\LeaveType;

class ResetMonthlyLeaveBalances extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'leaves:reset-monthly';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset monthly CL and SL balances and yearly EL balance';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        foreach (User::where('is_admin', false)->get() as $employee) {
            $balances = $employee->leave_balances ?? ['CL' => 1, 'SL' => 1, 'EL' => 12];
            foreach (LeaveType::whereIn('code', ['CL', 'SL'])->get() as $leaveType) {
                $balances[$leaveType->code] = $leaveType->default_days;
            }
            if (now()->month === 1) {
                $earned = LeaveType::where('code', 'EL')->first();
                $balances['EL'] = $earned?->default_days ?? 12;
            }
            $employee->update(['leave_balances' => $balances]);
        }
        $this->info('Monthly and yearly leave balances have been updated.');
        return self::SUCCESS;
    }
}
