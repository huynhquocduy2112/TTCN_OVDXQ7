<?php

namespace App\Console\Commands;

use App\Models\Membership;
use Illuminate\Console\Command;

class RefreshMemberships extends Command
{
    protected $signature = 'memberships:refresh';

    protected $description = 'Cập nhật trạng thái gói tập theo ngày (hết hạn, hết bảo lưu, gói xếp hàng bắt đầu)';

    public function handle(): int
    {
        Membership::refreshStatuses();
        $this->info('Đã cập nhật trạng thái các gói tập.');

        return self::SUCCESS;
    }
}
