<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BookModel;

class BookController extends BaseController
{
    public function index()
    {
        $model      = new BookModel();
        $keyword    = trim((string) $this->request->getGet('keyword'));
        $the_loai   = trim((string) $this->request->getGet('the_loai'));
        $nxb        = trim((string) $this->request->getGet('nxb'));
        $trang_thai = trim((string) $this->request->getGet('trang_thai'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countBooks($keyword, $the_loai, $nxb, $trang_thai);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset        = ($page - 1) * $limit;
        $ds_sach       = $model->getBooks($keyword, $the_loai, $nxb, $trang_thai, $limit, $offset);
        $ds_the_loai   = $model->getAllCategories();
        $ds_nxb        = $model->getAllPublishers();
        $next_code     = $model->getNextCode();
        $trashed_count = $model->countTrashedBooks();
        $is_filtering  = ($the_loai !== '' || $nxb !== '' || $trang_thai !== '');

        return view('Books/index', [
            'title'         => 'Quản lý sách',
            'ds_sach'       => $ds_sach,
            'ds_the_loai'   => $ds_the_loai,
            'ds_nxb'        => $ds_nxb,
            'keyword'       => $keyword,
            'the_loai'      => $the_loai,
            'nxb'           => $nxb,
            'trang_thai'    => $trang_thai,
            'is_filtering'  => $is_filtering,
            'limit'         => $limit,
            'total_rows'    => $total_rows,
            'total_page'    => $total_page,
            'page'          => $page,
            'next_code'     => $next_code,
            'trashed_count' => $trashed_count,
        ]);
    }

    public function handle()
    {
        $model       = new BookModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        try {
            // 1. THÊM MỚI & 2. CHỈNH SỬA
            if ($action_type === 'add' || ($action_type === 'edit' && $id > 0)) {
                $existing = null;
                if ($action_type === 'edit') {
                    $existing = $model->where('deleted_at', 0)->find($id);
                    if (!$existing) {
                        return redirect()->back()->with('error', 'Không tìm thấy cuốn sách cần chỉnh sửa!');
                    }
                }

                $ten_sach      = trim((string) ($postData['ten_sach'] ?? ''));
                $tac_gia       = trim((string) ($postData['tac_gia'] ?? ''));
                $rawTheLoaiIds = $postData['the_loai_ids'] ?? [];
                $rawNxbId      = trim((string) ($postData['nxb_id'] ?? ''));
                $rawSoLuong    = trim((string) ($postData['so_luong'] ?? ''));
                $is_damaged    = (($postData['is_damaged'] ?? '') === '1');

                if (!is_array($rawTheLoaiIds)) {
                    $rawTheLoaiIds = [];
                }

                $hasInvalidCategory = false;
                $the_loai_ids       = [];
                foreach ($rawTheLoaiIds as $rawId) {
                    $rawIdStr = trim((string) $rawId);
                    if ($rawIdStr === '' || !ctype_digit($rawIdStr) || (int) $rawIdStr <= 0) {
                        $hasInvalidCategory = true;
                        break;
                    }
                    $the_loai_ids[] = (int) $rawIdStr;
                }
                $the_loai_ids = array_values(array_unique($the_loai_ids));

                $formErrors = [];

                if ($ten_sach === '') {
                    $formErrors['ten_sach'] = 'Tên sách không được để trống.';
                }

                if ($tac_gia === '') {
                    $formErrors['tac_gia'] = 'Tác giả không được để trống.';
                }

                $nxb_id = (ctype_digit($rawNxbId) && (int) $rawNxbId > 0) ? (int) $rawNxbId : 0;
                if ($nxb_id <= 0) {
                    $formErrors['nxb_id'] = 'Vui lòng chọn nhà xuất bản.';
                } elseif (!$model->isActivePublisherExists($nxb_id)) {
                    $formErrors['nxb_id'] = 'Nhà xuất bản không hợp lệ hoặc đã bị xóa mềm.';
                }

                if ($rawSoLuong === '') {
                    $formErrors['so_luong'] = 'Vui lòng nhập số lượng sách.';
                } elseif (!ctype_digit($rawSoLuong)) {
                    $formErrors['so_luong'] = 'Số lượng sách phải là số nguyên lớn hơn hoặc bằng 0.';
                }

                $valid_tl_ids = [];
                if ($hasInvalidCategory) {
                    $formErrors['the_loai_ids'] = 'Có thể loại không hợp lệ.';
                } elseif (empty($the_loai_ids)) {
                    $formErrors['the_loai_ids'] = 'Vui lòng chọn ít nhất 1 thể loại sách.';
                } else {
                    $valid_tl_ids = $model->filterActiveCategoryIds($the_loai_ids);
                    if (count($valid_tl_ids) !== count($the_loai_ids)) {
                        $formErrors['the_loai_ids'] = 'Có thể loại không hợp lệ hoặc đã bị xóa mềm.';
                    }
                }

                if (!empty($formErrors)) {
                    $oldInput = [
                        'ten_sach'     => (string) ($postData['ten_sach'] ?? ''),
                        'tac_gia'      => (string) ($postData['tac_gia'] ?? ''),
                        'nxb_id'       => (string) ($postData['nxb_id'] ?? ''),
                        'so_luong'     => (string) ($postData['so_luong'] ?? ''),
                        'is_damaged'   => $is_damaged ? '1' : '0',
                        'the_loai_ids' => array_map('strval', $the_loai_ids),
                    ];

                    return redirect()->back()
                        ->with('form_errors', $formErrors)
                        ->with('form_mode', $action_type)
                        ->with('form_id', $id)
                        ->with('form_old', $oldInput);
                }

                $so_luong = (int) $rawSoLuong;

                // Trạng thái 'Sẵn sàng' / 'Tạm hết' tự quyết định theo số lượng, chỉ nhận nút gạt Sách hỏng
                $trang_thai = $is_damaged
                    ? 'Sách hỏng'
                    : (($so_luong <= 0) ? 'Tạm hết' : 'Sẵn sàng');

                $data = [
                    'ten_sach'   => $ten_sach,
                    'tac_gia'    => $tac_gia,
                    'nxb_id'     => $nxb_id,
                    'so_luong'   => $so_luong,
                    'trang_thai' => $trang_thai,
                ];

                if ($action_type === 'add') {
                    $data['ma_sach']    = $model->getNextCode();
                    $data['deleted_at'] = 0;

                    $model->saveBookWithCategories('add', 0, $data, $valid_tl_ids);
                    return redirect()->to('/books')->with('success', 'Thêm sách mới thành công (' . $data['ma_sach'] . ')!');
                }

                $model->saveBookWithCategories('edit', $id, $data, $valid_tl_ids);
                return redirect()->back()->with('success', 'Cập nhật thông tin sách thành công!');
            }

            // 3. XÓA MỀM (deleted_at = 1)
            if ($action_type === 'delete' && $id > 0) {
                $existing = $model->where('deleted_at', 0)->find($id);
                if (!$existing) {
                    return redirect()->back()->with('error', 'Sách không tồn tại hoặc đã bị xóa!');
                }

                if ($model->isBeingBorrowed($id)) {
                    return redirect()->back()->with('error', 'Không thể xóa sách vì đang có phiếu mượn chưa trả!');
                }

                if ($model->softDeleteBook($id)) {
                    return redirect()->back()
                        ->with('success', 'Đã thu hồi sách "' . $existing['ten_sach'] . '" (' . $existing['ma_sach'] . ')!')
                        ->with('show_trash_link', true);
                }

                return redirect()->back()->with('error', 'Không thể thu hồi cuốn sách này!');
            }

            return redirect()->to('/books');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Thao tác không thành công: ' . $e->getMessage());
        }
    }

    // DANH SÁCH SÁCH ĐÃ THU HỒI
    public function trash()
    {
        $model      = new BookModel();
        $keyword    = trim((string) $this->request->getGet('keyword'));
        $the_loai   = trim((string) $this->request->getGet('the_loai'));
        $nxb        = trim((string) $this->request->getGet('nxb'));
        $trang_thai = trim((string) $this->request->getGet('trang_thai'));

        $limit = (int) ($this->request->getGet('limit') ?? 10);
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $total_rows = $model->countTrashedBooks($keyword, $the_loai, $nxb, $trang_thai);
        $total_page = max(1, (int) ceil($total_rows / $limit));

        $page = (int) ($this->request->getGet('page') ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $total_page) {
            $page = $total_page;
        }

        $offset       = ($page - 1) * $limit;
        $ds_sach      = $model->getTrashedBooks($keyword, $the_loai, $nxb, $trang_thai, $limit, $offset);
        $ds_the_loai  = $model->getAllCategories(false);
        $ds_nxb       = $model->getAllPublishers(false);
        $is_filtering = ($the_loai !== '' || $nxb !== '' || $trang_thai !== '');

        return view('Books/trash', [
            'title'        => 'Sách đã thu hồi',
            'ds_sach'      => $ds_sach,
            'ds_the_loai'  => $ds_the_loai,
            'ds_nxb'       => $ds_nxb,
            'keyword'      => $keyword,
            'the_loai'     => $the_loai,
            'nxb'          => $nxb,
            'trang_thai'   => $trang_thai,
            'is_filtering' => $is_filtering,
            'limit'        => $limit,
            'total_rows'   => $total_rows,
            'total_page'   => $total_page,
            'page'         => $page,
        ]);
    }

    // XỬ LÝ KHÔI PHỤC & XÓA HẲN
    public function handleTrash()
    {
        $model       = new BookModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $keyword    = trim((string) ($postData['return_keyword'] ?? ''));
        $the_loai   = trim((string) ($postData['return_the_loai'] ?? ''));
        $nxb        = trim((string) ($postData['return_nxb'] ?? ''));
        $trang_thai = trim((string) ($postData['return_trang_thai'] ?? ''));
        $limit      = (int) ($postData['return_limit'] ?? 10);
        $page       = max(1, (int) ($postData['return_page'] ?? 1));
        if (!in_array($limit, [10, 25, 50], true)) {
            $limit = 10;
        }

        $queryParams = [];
        if ($keyword !== '') {
            $queryParams['keyword'] = $keyword;
        }
        if ($the_loai !== '') {
            $queryParams['the_loai'] = $the_loai;
        }
        if ($nxb !== '') {
            $queryParams['nxb'] = $nxb;
        }
        if ($trang_thai !== '') {
            $queryParams['trang_thai'] = $trang_thai;
        }
        if ($limit !== 10) {
            $queryParams['limit'] = $limit;
        }
        if ($page > 1) {
            $queryParams['page'] = $page;
        }
        $redirectUrl = base_url('books/trash') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');

        try {
            if ($id <= 0 || !in_array($action_type, ['restore', 'force_delete'], true)) {
                return redirect()->to($redirectUrl)->with('error', 'Yêu cầu không hợp lệ!');
            }

            $existing = $model->where('deleted_at', 1)->find($id);
            if (!$existing) {
                return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy cuốn sách trong danh sách đã thu hồi!');
            }

            $code = !empty($existing['ma_sach']) ? (string) $existing['ma_sach'] : sprintf('Sach%03d', $id);
            $name = (string) ($existing['ten_sach'] ?? '');

            // 1. KHÔI PHỤC (deleted_at: 1 -> 0)
            if ($action_type === 'restore') {
                if (!empty($existing['ma_sach']) && $model->isCodeExists((string) $existing['ma_sach'], $id, 0)) {
                    return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục vì mã "' . $existing['ma_sach'] . '" đang trùng với sách đang hoạt động!');
                }

                if ($model->restoreBook($id)) {
                    $warnings = [];
                    if (!empty($existing['nxb_id']) && !$model->isActivePublisherExists((int) $existing['nxb_id'])) {
                        $warnings[] = 'nhà xuất bản đang ở trạng thái đã thu hồi';
                    }

                    $catsMap     = $model->getBookCategoriesMap([$id]);
                    $deletedCats = [];
                    foreach ($catsMap[$id] ?? [] as $cat) {
                        if ((int) ($cat['deleted_at'] ?? 0) === 1) {
                            $deletedCats[] = $cat['ten_the_loai'];
                        }
                    }
                    if (!empty($deletedCats)) {
                        $warnings[] = 'thể loại đã thu hồi (' . implode(', ', $deletedCats) . ')';
                    }

                    $msg = 'Đã khôi phục sách "' . $name . '" (' . $code . ')!';
                    if (!empty($warnings)) {
                        $msg .= ' Lưu ý: sách này gắn với ' . implode(' và ', $warnings) . ' (hãy khôi phục hoặc sửa lại sách nếu cần).';
                    }

                    return redirect()->to($redirectUrl)->with('success', $msg);
                }

                return redirect()->to($redirectUrl)->with('error', 'Không thể khôi phục cuốn sách này!');
            }

            // 2. XÓA HẲN (DELETE sach_the_loai & DELETE sach)
            $totalBorrowRows = $model->countAllBorrowRecordsByBook($id);
            if ($totalBorrowRows > 0) {
                $activeSlips = $model->countActiveBorrowSlipsByBook($id);
                $detail      = ($activeSlips > 0) ? ' (' . $activeSlips . ' phiếu chưa trả)' : '';

                return redirect()->to($redirectUrl)->with(
                    'error',
                    'Không thể xóa hẳn sách "' . $name . '" (' . $code . ') vì còn ' . $totalBorrowRows . ' bản ghi lịch sử mượn/trả' . $detail . '.'
                );
            }

            if (($postData['confirm_force'] ?? '') !== '1') {
                return redirect()->to($redirectUrl)
                    ->with('form_errors', [
                        'confirm_force' => 'Vui lòng tích xác nhận hiểu rõ thao tác xóa hẳn không thể hoàn tác.',
                    ])
                    ->with('form_mode', 'force_delete')
                    ->with('form_id', $id);
            }

            if ($model->forceDeleteBook($id)) {
                return redirect()->to($redirectUrl)->with('success', 'Đã xóa hẳn sách "' . $name . '" (' . $code . ') khỏi cơ sở dữ liệu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn cuốn sách này!');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'foreign key constraint') !== false || (int) $e->getCode() === 1451) {
                return redirect()->to($redirectUrl)->with('error', 'Không thể xóa hẳn vì dữ liệu đang được bảng khác tham chiếu!');
            }

            return redirect()->to($redirectUrl)->with('error', 'Thao tác không thành công: ' . $msg);
        }
    }
}