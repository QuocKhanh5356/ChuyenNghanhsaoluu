<?php

namespace App\Console\Commands;

use App\Services\DatabaseAuditService;
use Illuminate\Console\Command;
use Throwable;

class AuditDatabase extends Command
{
    protected $signature = 'app:audit-database {--json : Trả báo cáo JSON không chứa thông tin tài khoản} {--check-files : Đọc và đối chiếu tệp ảnh} {--require-mysql : Báo lỗi nếu không phải MySQL}';

    protected $description = 'Chỉ đọc cấu trúc và dữ liệu để kiểm tra CSDL đồ án, không sửa bảng hoặc bản ghi';

    public function handle(DatabaseAuditService $audit): int
    {
        try {
            $result = $audit->inspect((bool) $this->option('check-files'), (bool) $this->option('require-mysql'));
        } catch (Throwable $error) {
            report($error);
            // Không in QueryException: tránh lộ thông số kết nối, email hoặc SQL chứa dữ liệu.
            $result = ['ok' => false, 'readonly' => true, 'error' => 'Không hoàn tất kiểm tra. Xem log cục bộ và kiểm tra kết nối/quyền đọc metadata.'];
        }
        if ($this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } elseif (isset($result['checks'])) {
            $this->table(['Kiểm tra', 'Kết quả', 'Chi tiết'], array_map(fn ($check) => [$check['key'], strtoupper($check['status']), $check['detail']], $result['checks']));
            $this->line('Driver: '.$result['driver'].' | PASS: '.$result['summary']['pass'].' | FAIL: '.$result['summary']['fail'].' | SKIP: '.$result['summary']['skip']);
            if ($result['ok']) {
                $this->info('PASS: các mục đã kiểm tra đều đạt. Mục SKIP cần được đối chiếu theo phạm vi.');
            } else {
                $this->error('FAIL: có mục cần rà soát; lệnh không tự sửa dữ liệu.');
            }
        } else {
            $this->error($result['error']);
        }

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
