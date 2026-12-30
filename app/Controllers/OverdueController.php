<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\OverdueModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings as WordSettings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;

class OverdueController extends BaseController
{
    private function canManageFines(): bool
    {
        return in_array((string) session()->get('role'), ['qtv', 'super_admin'], true);
    }

    private function today(): string
    {
        return date('Y-m-d');
    }

    private function normalizeLimit($raw): int
    {
        $limit = (int) ($raw ?? 10);
        return in_array($limit, [10, 25, 50], true) ? $limit : 10;
    }

    private function getOverdueState(OverdueModel $model, string $today): array
    {
        $keyword = trim((string) $this->request->getGet('keyword'));
        $mode    = trim((string) $this->request->getGet('mode'));
        $state   = trim((string) $this->request->getGet('state'));
        $limit   = $this->normalizeLimit($this->request->getGet('limit'));

        if (!in_array($mode, ['qua_han', 'tra_tre'], true)) {
            $mode = 'qua_han';
        }

        $totalRows = $model->countOverdue($keyword, $mode, $state, $today);
        $totalPage = max(1, (int) ceil($totalRows / $limit));
        $page      = max(1, min($totalPage, (int) ($this->request->getGet('page') ?? 1)));
        $list      = $model->getOverdueList($keyword, $mode, $state, $today, $limit, ($page - 1) * $limit);

        return [
            'ds_qua_han' => $list,
            'ov_keyword' => $keyword,
            'ov_mode'    => $mode,
            'ov_state'   => $state,
            'ov_limit'   => $limit,
            'ov_total'   => $totalRows,
            'ov_pages'   => $totalPage,
            'ov_page'    => $page,
        ];
    }

    private function getFineState(OverdueModel $model): array
    {
        $keyword   = trim((string) $this->request->getGet('fn_keyword'));
        $trangThai = trim((string) $this->request->getGet('fn_trang_thai'));
        $loaiPhat  = trim((string) $this->request->getGet('fn_loai_phat'));
        $tuNgay    = trim((string) $this->request->getGet('fn_tu_ngay'));
        $denNgay   = trim((string) $this->request->getGet('fn_den_ngay'));
        $limit     = $this->normalizeLimit($this->request->getGet('fn_limit'));

        $totalRows = $model->countFines($keyword, $trangThai, $loaiPhat, $tuNgay, $denNgay);
        $totalPage = max(1, (int) ceil($totalRows / $limit));
        $page      = max(1, min($totalPage, (int) ($this->request->getGet('fn_page') ?? 1)));
        $list      = $model->getFines($keyword, $trangThai, $loaiPhat, $tuNgay, $denNgay, $limit, ($page - 1) * $limit);

        return [
            'ds_phat'       => $list,
            'fn_keyword'    => $keyword,
            'fn_trang_thai' => $trangThai,
            'fn_loai_phat'  => $loaiPhat,
            'fn_tu_ngay'    => $tuNgay,
            'fn_den_ngay'   => $denNgay,
            'fn_limit'      => $limit,
            'fn_total'      => $totalRows,
            'fn_pages'      => $totalPage,
            'fn_page'       => $page,
        ];
    }

    public function index()
    {
        $model     = new OverdueModel();
        $today     = $this->today();
        $activeTab = ((string) $this->request->getGet('tab') === 'fines') ? 'fines' : 'overdue';

        return view('Overdue/index', array_merge(
            $this->getOverdueState($model, $today),
            $this->getFineState($model),
            [
                'title'          => 'Thống kê quá hạn & Xử lý phạt',
                'active_tab'     => $activeTab,
                'stats'          => $model->getStats($today),
                'borrow_options' => $model->getActiveBorrowOptions(),
                'can_manage'     => $this->canManageFines(),
                'today'          => $today,
                'fine_per_day'   => OverdueModel::FINE_PER_DAY,
                'max_renewals'   => OverdueModel::MAX_RENEWALS,
                'max_renew_days' => OverdueModel::MAX_RENEW_DAYS,
            ]
        ));
    }

    public function filter()
    {
        try {
            $model   = new OverdueModel();
            $today   = $this->today();
            $ovState = $this->getOverdueState($model, $today);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $ovState['ds_qua_han'],
                'stats'      => $model->getStats($today),
                'pagination' => [
                    'page'       => $ovState['ov_page'],
                    'limit'      => $ovState['ov_limit'],
                    'total_rows' => $ovState['ov_total'],
                    'total_page' => $ovState['ov_pages'],
                    'showing'    => count($ovState['ds_qua_han']),
                ],
                'filters'    => [
                    'keyword' => $ovState['ov_keyword'],
                    'mode'    => $ovState['ov_mode'],
                    'state'   => $ovState['ov_state'],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách quá hạn: ' . $e->getMessage(),
            ]);
        }
    }

    public function filterFines()
    {
        try {
            $model   = new OverdueModel();
            $today   = $this->today();
            $fnState = $this->getFineState($model);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $fnState['ds_phat'],
                'stats'      => $model->getStats($today),
                'can_manage' => $this->canManageFines(),
                'pagination' => [
                    'page'       => $fnState['fn_page'],
                    'limit'      => $fnState['fn_limit'],
                    'total_rows' => $fnState['fn_total'],
                    'total_page' => $fnState['fn_pages'],
                    'showing'    => count($fnState['ds_phat']),
                ],
                'filters'    => [
                    'fn_keyword'    => $fnState['fn_keyword'],
                    'fn_trang_thai' => $fnState['fn_trang_thai'],
                    'fn_loai_phat'  => $fnState['fn_loai_phat'],
                    'fn_tu_ngay'    => $fnState['fn_tu_ngay'],
                    'fn_den_ngay'   => $fnState['fn_den_ngay'],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách phiếu phạt: ' . $e->getMessage(),
            ]);
        }
    }

    public function detail(int $pmId)
    {
        try {
            $detail = (new OverdueModel())->getBorrowDetail($pmId, $this->today());
            if (!$detail) {
                return $this->response->setStatusCode(404)->setJSON([
                    'ok'      => false,
                    'message' => 'Không tìm thấy phiếu mượn.',
                ]);
            }
            return $this->response->setJSON(['ok' => true, 'data' => $detail]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải chi tiết phiếu mượn: ' . $e->getMessage(),
            ]);
        }
    }

    public function handle()
    {
        $postData    = $this->request->getPost();
        $action      = (string) ($postData['action_type'] ?? '');
        $activeTab   = ((string) ($postData['active_tab'] ?? 'overdue') === 'fines') ? 'fines' : 'overdue';
        $redirectUrl = base_url('overdue') . ($activeTab === 'fines' ? '?tab=fines' : '');
        $userId      = (int) session()->get('user_id');

        if ($userId <= 0) {
            return redirect()->to('/login')->with('error', 'Phiên đăng nhập không hợp lệ, vui lòng đăng nhập lại.');
        }

        $model = new OverdueModel();
        $today = $this->today();

        try {
            if ($action === 'renew') {
                $res = $model->renewBorrow(
                    (int) ($postData['phieu_muon_id'] ?? 0),
                    trim((string) ($postData['han_tra_moi'] ?? '')),
                    trim((string) ($postData['ly_do'] ?? '')),
                    $userId,
                    $today
                );
                return redirect()->to($redirectUrl)->with(
                    'success',
                    'Đã gia hạn phiếu ' . $res['ma_pm'] . ' (' . $res['ma_gh'] . ') đến ngày ' . date('d/m/Y', strtotime($res['han_moi'])) . '!'
                );
            }

            if ($action === 'create_fine') {
                $res = $model->createFine($postData, $userId, $today);
                return redirect()->to(base_url('overdue?tab=fines'))->with(
                    'success',
                    'Đã lập phiếu phạt ' . $res['ma_pp'] . ' cho phiếu ' . $res['ma_pm']
                    . ' với số tiền ' . number_format($res['so_tien_phat'], 0, ',', '.') . 'đ!'
                );
            }

            if ($action === 'collect_fine') {
                $res = $model->collectFine(
                    (int) ($postData['fine_id'] ?? 0),
                    trim((string) ($postData['ngay_thu'] ?? $today)),
                    trim((string) ($postData['ghi_chu'] ?? '')),
                    $userId,
                    $today
                );
                return redirect()->to(base_url('overdue?tab=fines'))->with(
                    'success',
                    'Đã xác nhận thu ' . number_format($res['so_tien_phat'], 0, ',', '.') . 'đ cho phiếu phạt ' . $res['ma_pp'] . '!'
                );
            }

            if ($action === 'waive_fine') {
                if (!$this->canManageFines()) {
                    return redirect()->to($redirectUrl)->with('error', 'Chỉ Quản trị viên hoặc Super Admin mới có quyền miễn giảm phạt.');
                }
                $res = $model->waiveFine(
                    (int) ($postData['fine_id'] ?? 0),
                    trim((string) ($postData['ghi_chu'] ?? '')),
                    $userId
                );
                return redirect()->to(base_url('overdue?tab=fines'))->with(
                    'success',
                    'Đã miễn giảm phiếu phạt ' . $res['ma_pp'] . '!'
                );
            }

            if ($action === 'delete_fine') {
                if (!$this->canManageFines()) {
                    return redirect()->to($redirectUrl)->with('error', 'Chỉ Quản trị viên hoặc Super Admin mới có quyền xóa phiếu phạt.');
                }
                $res = $model->softDeleteFine((int) ($postData['fine_id'] ?? 0));
                return redirect()->to(base_url('overdue?tab=fines'))->with(
                    'success',
                    'Đã xóa mềm phiếu phạt ' . $res['ma_pp'] . '!'
                );
            }

            return redirect()->to($redirectUrl)->with('error', 'Thao tác không hợp lệ.');
        } catch (\Throwable $e) {
            return redirect()->to($redirectUrl)->with('error', $e->getMessage());
        }
    }

    // ============== XUẤT EXCEL (.xlsx) BẰNG PHPSPREADSHEET ==============
    public function exportExcel()
    {
        if (!class_exists(Spreadsheet::class)) {
            return redirect()->to('/overdue')->with(
                'error',
                'Chưa cài đặt PhpSpreadsheet. Chạy lệnh: composer require phpoffice/phpspreadsheet phpoffice/phpword'
            );
        }

        $model = new OverdueModel();
        $today = $this->today();
        $type  = ((string) $this->request->getGet('type') === 'fines') ? 'fines' : 'overdue';

        try {
            $spreadsheet = new Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();

            $headerStyle = [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BFBFBF']]],
            ];
            $cellBorder = [
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9D9D9']]],
            ];

            if ($type === 'fines') {
                $rows = $model->getFines(
                    trim((string) $this->request->getGet('fn_keyword')),
                    trim((string) $this->request->getGet('fn_trang_thai')),
                    trim((string) $this->request->getGet('fn_loai_phat')),
                    trim((string) $this->request->getGet('fn_tu_ngay')),
                    trim((string) $this->request->getGet('fn_den_ngay')),
                    5000,
                    0
                );

                $sheet->setTitle('Phieu phat');
                $sheet->mergeCells('A1:K1');
                $sheet->setCellValue('A1', 'DANH SÁCH PHIẾU PHẠT THƯ VIỆN');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->mergeCells('A2:K2');
                $sheet->setCellValue('A2', 'Ngày xuất báo cáo: ' . date('d/m/Y H:i'));
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $headers = ['STT', 'Mã PP', 'Mã PM', 'Người mượn', 'SĐT', 'Loại phạt', 'Ngày quá hạn', 'Số tiền (VNĐ)', 'Trạng thái', 'Ngày thu', 'Lý do / Ghi chú'];
                foreach ($headers as $idx => $h) {
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($idx + 1) . '4', $h);
                }
                $sheet->getStyle('A4:K4')->applyFromArray($headerStyle);
                $sheet->getRowDimension(4)->setRowHeight(24);

                $r         = 5;
                $totalFine = 0.0;
                foreach ($rows as $i => $row) {
                    $note = trim((string) ($row['ly_do'] ?? ''));
                    if (!empty($row['ghi_chu'])) {
                        $note .= ($note !== '' ? ' | ' : '') . $row['ghi_chu'];
                    }

                    $sheet->setCellValue('A' . $r, $i + 1);
                    $sheet->setCellValueExplicit('B' . $r, (string) $row['ma_pp'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('C' . $r, (string) $row['ma_pm_hien_thi'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('D' . $r, (string) ($row['ho_ten_nguoi_muon'] ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('E' . $r, (string) ($row['so_dien_thoai_nguoi_muon'] ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('F' . $r, (string) $row['loai_phat'], DataType::TYPE_STRING);
                    $sheet->setCellValue('G' . $r, (int) $row['so_ngay_qua_han']);
                    $sheet->setCellValue('H' . $r, (float) $row['so_tien_phat']);
                    $sheet->setCellValueExplicit('I' . $r, (string) $row['trang_thai'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('J' . $r, !empty($row['ngay_thu']) ? date('d/m/Y', strtotime($row['ngay_thu'])) : '', DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('K' . $r, $note, DataType::TYPE_STRING);

                    $totalFine += (float) $row['so_tien_phat'];
                    $r++;
                }

                if ($r > 5) {
                    $sheet->getStyle('A5:K' . ($r - 1))->applyFromArray($cellBorder);
                    $sheet->getStyle('H5:H' . ($r - 1))->getNumberFormat()->setFormatCode('#,##0');
                }

                $sheet->mergeCells('A' . $r . ':G' . $r);
                $sheet->setCellValue('A' . $r, 'TỔNG CỘNG TIỀN PHẠT:');
                $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->setCellValue('H' . $r, $totalFine);
                $sheet->getStyle('H' . $r)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('A' . $r . ':K' . $r)->getFont()->setBold(true);
                $sheet->getStyle('A' . $r . ':K' . $r)->applyFromArray($cellBorder);

                for ($c = 1; $c <= 11; $c++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
                }
                $filename = 'danh-sach-phieu-phat-' . date('Ymd-His') . '.xlsx';
            } else {
                $keyword = trim((string) $this->request->getGet('keyword'));
                $mode    = trim((string) $this->request->getGet('mode'));
                $state   = trim((string) $this->request->getGet('state'));
                if (!in_array($mode, ['qua_han', 'tra_tre'], true)) {
                    $mode = 'qua_han';
                }

                $rows = $model->getOverdueList($keyword, $mode, $state, $today, 5000, 0);

                $sheet->setTitle($mode === 'tra_tre' ? 'Da tra tre' : 'Sach qua han');
                $sheet->mergeCells('A1:J1');
                $sheet->setCellValue('A1', $mode === 'tra_tre' ? 'BÁO CÁO PHIẾU MƯỢN ĐÃ TRẢ TRỄ' : 'BÁO CÁO SÁCH QUÁ HẠN CHƯA TRẢ');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->mergeCells('A2:J2');
                $sheet->setCellValue(
                    'A2',
                    'Ngày xuất báo cáo: ' . date('d/m/Y H:i') . ' | Mức phạt: ' . number_format(OverdueModel::FINE_PER_DAY, 0, ',', '.') . 'đ/ngày'
                );
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $headers = [
                    'STT', 'Mã PM', 'Người mượn', 'SĐT', 'Sách mượn', 'Hạn trả',
                    $mode === 'tra_tre' ? 'Ngày trả' : 'Tình trạng',
                    $mode === 'tra_tre' ? 'Số ngày trễ' : 'Ngày quá hạn',
                    'Phạt dự kiến (VNĐ)', 'Đã gia hạn',
                ];
                foreach ($headers as $idx => $h) {
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($idx + 1) . '4', $h);
                }
                $sheet->getStyle('A4:J4')->applyFromArray($headerStyle);
                $sheet->getRowDimension(4)->setRowHeight(24);

                $r        = 5;
                $totalEst = 0.0;
                foreach ($rows as $i => $row) {
                    $colG = ($mode === 'tra_tre' && !empty($row['max_ngay_tra']))
                        ? date('d/m/Y', strtotime($row['max_ngay_tra']))
                        : ($row['unpaid_fines'] > 0 ? 'Có phạt chưa thu' : ($row['total_fines'] > 0 ? 'Đã xử lý phạt' : 'Chưa lập phạt'));

                    $sheet->setCellValue('A' . $r, $i + 1);
                    $sheet->setCellValueExplicit('B' . $r, (string) $row['ma_pm_hien_thi'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('C' . $r, (string) ($row['ho_ten_nguoi_muon'] ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('D' . $r, (string) ($row['so_dien_thoai_nguoi_muon'] ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('E' . $r, (string) $row['books_summary'], DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('F' . $r, !empty($row['han_tra']) ? date('d/m/Y', strtotime($row['han_tra'])) : '', DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('G' . $r, $colG, DataType::TYPE_STRING);
                    $sheet->setCellValue('H' . $r, (int) $row['so_ngay_qua_han']);
                    $sheet->setCellValue('I' . $r, (float) $row['tien_phat_du_kien']);
                    $sheet->setCellValueExplicit('J' . $r, $row['so_lan_gia_han'] . '/' . $row['max_gia_han'], DataType::TYPE_STRING);

                    $totalEst += (float) $row['tien_phat_du_kien'];
                    $r++;
                }

                if ($r > 5) {
                    $sheet->getStyle('A5:J' . ($r - 1))->applyFromArray($cellBorder);
                    $sheet->getStyle('I5:I' . ($r - 1))->getNumberFormat()->setFormatCode('#,##0');
                }

                $sheet->mergeCells('A' . $r . ':H' . $r);
                $sheet->setCellValue('A' . $r, 'TỔNG TIỀN PHẠT DỰ KIẾN:');
                $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->setCellValue('I' . $r, $totalEst);
                $sheet->getStyle('I' . $r)->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('A' . $r . ':J' . $r)->getFont()->setBold(true);
                $sheet->getStyle('A' . $r . ':J' . $r)->applyFromArray($cellBorder);

                for ($c = 1; $c <= 10; $c++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
                }
                $filename = 'bao-cao-qua-han-' . date('Ymd-His') . '.xlsx';
            }

            $tmpDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'exports';
            if (!is_dir($tmpDir) && !mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
                throw new \RuntimeException('Không thể tạo thư mục xuất file tạm.');
            }
            $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . uniqid('exp_', true) . '.xlsx';

            (new Xlsx($spreadsheet))->save($tmpFile);
            $binary = file_get_contents($tmpFile);
            @unlink($tmpFile);

            if ($binary === false) {
                throw new \RuntimeException('Không thể đọc file Excel vừa tạo.');
            }

            return $this->response->download($filename, $binary)
                ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        } catch (\Throwable $e) {
            return redirect()->to('/overdue')->with('error', 'Xuất Excel thất bại: ' . $e->getMessage());
        }
    }

    // ============== XUẤT WORD (.docx) BẰNG PHPWORD ==============
    public function exportWord()
    {
        if (!class_exists(PhpWord::class)) {
            return redirect()->to('/overdue')->with(
                'error',
                'Chưa cài đặt PhpWord. Chạy lệnh: composer require phpoffice/phpspreadsheet phpoffice/phpword'
            );
        }

        $model  = new OverdueModel();
        $today  = $this->today();
        $type   = (string) ($this->request->getGet('type') ?? 'overdue');
        $pmId   = (int) ($this->request->getGet('pm_id') ?? 0);
        $fineId = (int) ($this->request->getGet('fine_id') ?? 0);

        try {
            WordSettings::setOutputEscapingEnabled(true);
            $phpWord = new PhpWord();
            $phpWord->setDefaultFontName('Times New Roman');
            $phpWord->setDefaultFontSize(12);

            $tableStyle = [
                'borderSize'  => 6,
                'borderColor' => '666666',
                'cellMargin'  => 80,
                'alignment'   => JcTable::CENTER,
            ];
            $headCell   = ['bgColor' => 'E9ECEF', 'valign' => 'center'];
            $boldFont   = ['bold' => true];
            $centerPara = ['alignment' => Jc::CENTER];
            $rightPara  = ['alignment' => Jc::RIGHT];
            $dateLine   = 'Hà Nội, ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y');

            if ($type === 'notice' && $pmId > 0) {
                $detail = $model->getBorrowDetail($pmId, $today);
                if (!$detail) {
                    return redirect()->to('/overdue')->with('error', 'Không tìm thấy phiếu mượn để xuất biên bản.');
                }

                $pm         = $detail['borrow'];
                $books      = $detail['books'];
                $isReturned = ($pm['trang_thai'] === 'Đã trả' && !empty($detail['return_info']['ngay_tra']));
                $section    = $phpWord->addSection();

                $section->addText(
                    $isReturned ? 'THƯ VIỆN — THÔNG BÁO TRẢ SÁCH TRỄ HẠN' : 'THƯ VIỆN — THÔNG BÁO NHẮC TRẢ SÁCH QUÁ HẠN',
                    ['bold' => true, 'size' => 15],
                    $centerPara
                );
                $section->addText($dateLine, ['italic' => true], $centerPara);
                $section->addTextBreak(1);

                $section->addText('Mã phiếu mượn: ' . $pm['ma_pm_hien_thi'], $boldFont);
                $section->addText('Người mượn: ' . ($pm['ho_ten_nguoi_muon'] ?? '-'));
                $section->addText('Số điện thoại: ' . ($pm['so_dien_thoai_nguoi_muon'] ?? '-') . '   |   Email: ' . ($pm['email_nguoi_muon'] ?? '-'));
                $section->addText('Ngày mượn: ' . date('d/m/Y', strtotime($pm['ngay_muon'])) . '   |   Hạn trả: ' . date('d/m/Y', strtotime($pm['han_tra'])));

                $labelDate = $isReturned
                    ? 'Ngày trả thực tế: ' . date('d/m/Y', strtotime($detail['return_info']['ngay_tra'])) . ' (trễ ' . $pm['so_ngay_qua_han'] . ' ngày)'
                    : 'Số ngày quá hạn tính đến ' . date('d/m/Y', strtotime($today)) . ': ' . $pm['so_ngay_qua_han'] . ' ngày';
                $section->addText($labelDate, ['bold' => true, 'color' => 'C00000']);

                $section->addText(
                    'Tiền phạt quá hạn tạm tính (' . number_format(OverdueModel::FINE_PER_DAY, 0, ',', '.') . 'đ/ngày): '
                    . number_format($pm['tien_phat_du_kien'], 0, ',', '.') . ' VNĐ',
                    $boldFont
                );
                $section->addTextBreak(1);

                $section->addText($isReturned ? 'Danh sách sách đã mượn:' : 'Danh sách sách đang mượn:', $boldFont);
                $table = $section->addTable($tableStyle);
                $table->addRow();
                $table->addCell(800, $headCell)->addText('STT', $boldFont, $centerPara);
                $table->addCell(1600, $headCell)->addText('Mã sách', $boldFont, $centerPara);
                $table->addCell(4800, $headCell)->addText('Tên sách', $boldFont, $centerPara);
                $table->addCell(1800, $headCell)->addText('Số lượng', $boldFont, $centerPara);

                foreach ($books as $idx => $b) {
                    $table->addRow();
                    $table->addCell(800)->addText((string) ($idx + 1), [], $centerPara);
                    $table->addCell(1600)->addText($b['ma_sach'], [], $centerPara);
                    $table->addCell(4800)->addText($b['ten_sach']);
                    $table->addCell(1800)->addText((string) $b['so_luong'], [], $centerPara);
                }

                $section->addTextBreak(1);
                $section->addText(
                    $isReturned
                        ? 'Bạn đọc vui lòng kiểm tra và hoàn tất nghĩa vụ nộp phạt (nếu chưa đóng) theo quy định thư viện.'
                        : 'Đề nghị bạn đọc sớm mang sách đến thư viện hoàn trả hoặc liên hệ gia hạn/đóng phạt theo quy định.'
                );
                $section->addTextBreak(2);

                $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct']);
                $sig->addRow();
                $sig->addCell(4500)->addText('Người mượn', $boldFont, $centerPara);
                $sig->addCell(4500)->addText('Nhân viên lập thông báo', $boldFont, $centerPara);
                $sig->addRow();
                $sig->addCell(4500)->addText('(Ký, ghi rõ họ tên)', ['italic' => true], $centerPara);
                $sig->addCell(4500)->addText('(Ký, ghi rõ họ tên)', ['italic' => true], $centerPara);

                $filename = 'thong-bao-qua-han-' . $pm['ma_pm_hien_thi'] . '.docx';
            } elseif ($type === 'fine' && $fineId > 0) {
                $detail = $model->getFineDetailForExport($fineId);
                if (!$detail) {
                    return redirect()->to('/overdue?tab=fines')->with('error', 'Không tìm thấy phiếu phạt để xuất biên bản.');
                }

                $f       = $detail['fine'];
                $books   = $detail['books'];
                $section = $phpWord->addSection();

                $section->addText('THƯ VIỆN — BIÊN BẢN / PHIẾU PHẠT', ['bold' => true, 'size' => 15], $centerPara);
                $section->addText($dateLine, ['italic' => true], $centerPara);
                $section->addTextBreak(1);

                $section->addText('Mã phiếu phạt: ' . $f['ma_pp'] . '   |   Mã phiếu mượn: ' . $f['ma_pm_hien_thi'], $boldFont);
                $section->addText('Người mượn: ' . ($f['ho_ten_nguoi_muon'] ?? '-') . '   |   SĐT: ' . ($f['so_dien_thoai_nguoi_muon'] ?? '-'));
                $section->addText('Loại phạt: ' . $f['loai_phat'] . '   |   Trạng thái: ' . $f['trang_thai']);
                if ((int) $f['so_ngay_qua_han'] > 0) {
                    $section->addText(
                        'Số ngày quá hạn: ' . (int) $f['so_ngay_qua_han'] . ' ngày x '
                        . number_format((float) $f['muc_phat_moi_ngay'], 0, ',', '.') . 'đ/ngày'
                    );
                }
                $section->addText(
                    'Tổng tiền phạt: ' . number_format((float) $f['so_tien_phat'], 0, ',', '.') . ' VNĐ',
                    ['bold' => true, 'color' => 'C00000', 'size' => 13]
                );
                $section->addText('Lý do: ' . ($f['ly_do'] ?? '-'));
                if (!empty($f['ghi_chu'])) {
                    $section->addText('Ghi chú: ' . $f['ghi_chu']);
                }
                if (!empty($f['ngay_thu'])) {
                    $section->addText('Ngày thu: ' . date('d/m/Y', strtotime($f['ngay_thu'])) . ' — Người thu: ' . ($f['ten_nguoi_thu'] ?? '-'));
                }
                $section->addTextBreak(1);

                if (!empty($books)) {
                    $section->addText('Sách liên quan trong phiếu mượn:', $boldFont);
                    $table = $section->addTable($tableStyle);
                    $table->addRow();
                    $table->addCell(800, $headCell)->addText('STT', $boldFont, $centerPara);
                    $table->addCell(1600, $headCell)->addText('Mã sách', $boldFont, $centerPara);
                    $table->addCell(4800, $headCell)->addText('Tên sách', $boldFont, $centerPara);
                    $table->addCell(1800, $headCell)->addText('Số lượng', $boldFont, $centerPara);

                    foreach ($books as $idx => $b) {
                        $table->addRow();
                        $table->addCell(800)->addText((string) ($idx + 1), [], $centerPara);
                        $table->addCell(1600)->addText($b['ma_sach'], [], $centerPara);
                        $table->addCell(4800)->addText($b['ten_sach']);
                        $table->addCell(1800)->addText((string) $b['so_luong'], [], $centerPara);
                    }
                    $section->addTextBreak(2);
                }

                $sig = $section->addTable(['width' => 100 * 50, 'unit' => 'pct']);
                $sig->addRow();
                $sig->addCell(4500)->addText('Người nộp phạt', $boldFont, $centerPara);
                $sig->addCell(4500)->addText('Nhân viên lập phiếu', $boldFont, $centerPara);
                $sig->addRow();
                $sig->addCell(4500)->addText('(Ký, ghi rõ họ tên)', ['italic' => true], $centerPara);
                $sig->addCell(4500)->addText('(Ký, ghi rõ họ tên)', ['italic' => true], $centerPara);

                $filename = 'phieu-phat-' . $f['ma_pp'] . '.docx';
            } else {
                $keyword = trim((string) $this->request->getGet('keyword'));
                $mode    = trim((string) $this->request->getGet('mode'));
                $state   = trim((string) $this->request->getGet('state'));
                if (!in_array($mode, ['qua_han', 'tra_tre'], true)) {
                    $mode = 'qua_han';
                }

                $rows    = $model->getOverdueList($keyword, $mode, $state, $today, 1000, 0);
                $section = $phpWord->addSection(['orientation' => 'landscape']);

                $section->addText(
                    $mode === 'tra_tre' ? 'BÁO CÁO TỔNG HỢP PHIẾU ĐÃ TRẢ TRỄ' : 'BÁO CÁO TỔNG HỢP SÁCH QUÁ HẠN',
                    ['bold' => true, 'size' => 15],
                    $centerPara
                );
                $section->addText($dateLine . ' — Tổng số: ' . count($rows) . ' phiếu', ['italic' => true], $centerPara);
                $section->addTextBreak(1);

                $table = $section->addTable($tableStyle);
                $table->addRow();
                $table->addCell(700, $headCell)->addText('STT', $boldFont, $centerPara);
                $table->addCell(1200, $headCell)->addText('Mã PM', $boldFont, $centerPara);
                $table->addCell(2400, $headCell)->addText('Người mượn', $boldFont, $centerPara);
                $table->addCell(1500, $headCell)->addText('SĐT', $boldFont, $centerPara);
                $table->addCell(3600, $headCell)->addText('Sách mượn', $boldFont, $centerPara);
                $table->addCell(1400, $headCell)->addText('Hạn trả', $boldFont, $centerPara);
                $table->addCell(1200, $headCell)->addText($mode === 'tra_tre' ? 'Trễ' : 'Quá hạn', $boldFont, $centerPara);
                $table->addCell(1900, $headCell)->addText('Phạt dự kiến', $boldFont, $centerPara);

                $total = 0.0;
                foreach ($rows as $i => $row) {
                    $table->addRow();
                    $table->addCell(700)->addText((string) ($i + 1), [], $centerPara);
                    $table->addCell(1200)->addText($row['ma_pm_hien_thi'], [], $centerPara);
                    $table->addCell(2400)->addText((string) ($row['ho_ten_nguoi_muon'] ?? ''));
                    $table->addCell(1500)->addText((string) ($row['so_dien_thoai_nguoi_muon'] ?? ''), [], $centerPara);
                    $table->addCell(3600)->addText((string) $row['books_summary']);
                    $table->addCell(1400)->addText(date('d/m/Y', strtotime($row['han_tra'])), [], $centerPara);
                    $table->addCell(1200)->addText($row['so_ngay_qua_han'] . ' ngày', [], $centerPara);
                    $table->addCell(1900)->addText(number_format((float) $row['tien_phat_du_kien'], 0, ',', '.') . 'đ', [], $rightPara);
                    $total += (float) $row['tien_phat_du_kien'];
                }

                $section->addTextBreak(1);
                $section->addText('Tổng tiền phạt dự kiến: ' . number_format($total, 0, ',', '.') . ' VNĐ', $boldFont, $rightPara);

                $filename = 'bao-cao-qua-han-' . date('Ymd-His') . '.docx';
            }

            $tmpDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'exports';
            if (!is_dir($tmpDir) && !mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
                throw new \RuntimeException('Không thể tạo thư mục xuất file tạm.');
            }
            $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . uniqid('doc_', true) . '.docx';

            WordIOFactory::createWriter($phpWord, 'Word2007')->save($tmpFile);
            $binary = file_get_contents($tmpFile);
            @unlink($tmpFile);

            if ($binary === false) {
                throw new \RuntimeException('Không thể đọc file Word vừa tạo.');
            }

            return $this->response->download($filename, $binary)
                ->setContentType('application/vnd.openxmlformats-officedocument.wordprocessingml.document')
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        } catch (\Throwable $e) {
            return redirect()->to('/overdue')->with('error', 'Xuất Word thất bại: ' . $e->getMessage());
        }
    }
}