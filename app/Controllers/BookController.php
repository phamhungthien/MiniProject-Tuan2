<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BookModel;
use Exception;
use Throwable;

class BookController extends BaseController
{
    private function canManageBooks(): bool
    {
        return in_array((string) session()->get('role'), ['qtv', 'super_admin'], true);
    }

    private function getCoverUploadDir(): string
    {
        return rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'books';
    }

    private function buildCoverUrl(?string $fileName): string
    {
        $cleanName = basename(trim((string) $fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            return '';
        }

        return base_url('uploads/books/' . $cleanName);
    }

    private function deleteCoverFile(?string $fileName): void
    {
        $cleanName = basename(trim((string) $fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            return;
        }

        $fullPath = $this->getCoverUploadDir() . DIRECTORY_SEPARATOR . $cleanName;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function formatBookRow(array $sach): array
    {
        $sach['id']                  = (int) ($sach['id'] ?? 0);
        $sach['nxb_id']              = (int) ($sach['nxb_id'] ?? 0);
        $sach['nxb_deleted']         = (int) ($sach['nxb_deleted'] ?? 0);
        $sach['so_luong']            = (int) ($sach['so_luong'] ?? 0);
        $sach['anh_bia']             = (string) ($sach['anh_bia'] ?? '');
        $sach['anh_bia_url']         = $this->buildCoverUrl($sach['anh_bia']);
        $sach['trang_thai_hien_tai'] = (($sach['trang_thai'] ?? '') === 'Sách hỏng')
            ? 'Sách hỏng'
            : (($sach['so_luong'] <= 0) ? 'Tạm hết' : 'Sẵn sàng');

        return $sach;
    }

    private function getFilterState(BookModel $model): array
    {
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

        $offset  = ($page - 1) * $limit;
        $rawList = $model->getBooks($keyword, $the_loai, $nxb, $trang_thai, $limit, $offset);
        $ds_sach = array_map(fn (array $row): array => $this->formatBookRow($row), $rawList);

        return [
            'ds_sach'      => $ds_sach,
            'keyword'      => $keyword,
            'the_loai'     => $the_loai,
            'nxb'          => $nxb,
            'trang_thai'   => $trang_thai,
            'is_filtering' => ($the_loai !== '' || $nxb !== '' || $trang_thai !== ''),
            'limit'        => $limit,
            'total_rows'   => $total_rows,
            'total_page'   => $total_page,
            'page'         => $page,
        ];
    }

    public function index()
    {
        $model = new BookModel();
        $state = $this->getFilterState($model);
        
        return view('Books/index', array_merge($state, [
            'title'         => 'Quản lý sách',
            'ds_the_loai'   => $model->getAllCategories(),
            'ds_nxb'        => $model->getAllPublishers(),
            'next_code'     => $model->getNextCode(),
            'trashed_count' => $model->countTrashedBooks(),
            'can_manage'    => $this->canManageBooks(),
        ]));
    }

    // API nội bộ trả JSON cho Fetch API lọc sách không reload trang
    public function filter()
    {
        try{
            $model = new BookModel();
        $state = $this->getFilterState($model);

        return $this->response->setJSON([
            'ok'         => true,
            'data'       => $state['ds_sach'],
            'can_manage' => $this->canManageBooks(),
            'pagination' => [
                'page'       => $state['page'],
                'limit'      => $state['limit'],
                'total_rows' => $state['total_rows'],
                'total_page' => $state['total_page'],
                'showing'    => count($state['ds_sach']),
            ],
            'filters'    => [
                'keyword'      => $state['keyword'],
                'the_loai'     => $state['the_loai'],
                'nxb'          => $state['nxb'],
                'trang_thai'   => $state['trang_thai'],
                'is_filtering' => $state['is_filtering'],
            ],
        ]);
        } catch(\Throwable $e ){
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách sách: ' . $e->getMessage(),
            ]);
        }
    }

    public function handle()
    {
        $model       = new BookModel();
        $postData    = $this->request->getPost();
        $action_type = (string) ($postData['action_type'] ?? '');
        $id          = (int) ($postData['id'] ?? 0);

        $uploadedFileName = null;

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
                $remove_cover  = (($postData['remove_cover'] ?? '') === '1');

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

                // CI4 Validation Rules
                $rules = [
                    'ten_sach' => 'required|max_length[200]',
                    'tac_gia'  => 'required|max_length[100]',
                    'nxb_id'   => 'required|is_natural_no_zero',
                    'so_luong' => 'required|is_natural',
                ];

                $messages = [
                    'ten_sach' => [
                        'required'   => 'Tên sách không được để trống.',
                        'max_length' => 'Tên sách tối đa 200 ký tự.',
                    ],
                    'tac_gia' => [
                        'required'   => 'Tác giả không được để trống.',
                        'max_length' => 'Tác giả tối đa 100 ký tự.',
                    ],
                    'nxb_id' => [
                        'required'           => 'Vui lòng chọn nhà xuất bản.',
                        'is_natural_no_zero' => 'Vui lòng chọn nhà xuất bản hợp lệ.',
                    ],
                    'so_luong' => [
                        'required'   => 'Vui lòng nhập số lượng sách.',
                        'is_natural' => 'Số lượng sách phải là số nguyên lớn hơn hoặc bằng 0.',
                    ],
                ];

                $coverFile      = $this->request->getFile('anh_bia');
                $hasCoverUpload = ($coverFile !== null && $coverFile->getError() !== UPLOAD_ERR_NO_FILE);

                if ($hasCoverUpload) {
                    $rules['anh_bia'] = 'uploaded[anh_bia]|max_size[anh_bia,2048]|is_image[anh_bia]|mime_in[anh_bia,image/jpg,image/jpeg,image/png,image/webp]|ext_in[anh_bia,jpg,jpeg,png,webp]';
                    $messages['anh_bia'] = [
                        'uploaded' => 'Tải ảnh bìa thất bại (file vượt giới hạn máy chủ hoặc lỗi tải lên).',
                        'max_size' => 'Ảnh bìa không được vượt quá 2MB.',
                        'is_image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
                        'mime_in'  => 'Chỉ chấp nhận định dạng ảnh JPG, JPEG, PNG hoặc WEBP.',
                        'ext_in'   => 'Đuôi file ảnh chỉ được là jpg, jpeg, png hoặc webp.',
                    ];
                }

                $formErrors = [];
                if (!$this->validate($rules, $messages)) {
                    $formErrors = $this->validator->getErrors();
                }

                // Kiểm tra khóa ngoại NXB & thể loại đang hoạt động
                $nxb_id = (ctype_digit($rawNxbId) && (int) $rawNxbId > 0) ? (int) $rawNxbId : 0;
                if (!isset($formErrors['nxb_id']) && !$model->isActivePublisherExists($nxb_id)) {
                    $formErrors['nxb_id'] = 'Nhà xuất bản không hợp lệ hoặc đã bị xóa mềm.';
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
                        'remove_cover' => $remove_cover ? '1' : '0',
                        'the_loai_ids' => array_map('strval', $the_loai_ids),
                    ];

                    return redirect()->back()
                        ->with('form_errors', $formErrors)
                        ->with('form_mode', $action_type)
                        ->with('form_id', $id)
                        ->with('form_old', $oldInput);
                }

                // Xử lý lưu ảnh bìa an toàn
                $oldCover     = ($action_type === 'edit') ? (string) ($existing['anh_bia'] ?? '') : '';
                $newCoverName = ($action_type === 'edit' && $oldCover !== '') ? $oldCover : null;

                if ($hasCoverUpload && $coverFile->isValid() && !$coverFile->hasMoved()) {
                    $uploadDir = $this->getCoverUploadDir();
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        throw new \RuntimeException('Không thể tạo thư mục lưu ảnh bìa.');
                    }

                    $uploadedFileName = $coverFile->getRandomName();
                    $coverFile->move($uploadDir, $uploadedFileName);
                    $newCoverName = $uploadedFileName;
                } elseif ($action_type === 'edit' && $remove_cover) {
                    $newCoverName = null;
                }

                $so_luong   = (int) $rawSoLuong;
                $trang_thai = $is_damaged
                    ? 'Sách hỏng'
                    : (($so_luong <= 0) ? 'Tạm hết' : 'Sẵn sàng');

                $data = [
                    'ten_sach'   => $ten_sach,
                    'tac_gia'    => $tac_gia,
                    'anh_bia'    => $newCoverName,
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

                // Chỉ xóa file cũ sau khi cập nhật DB thành công
                if ($oldCover !== '' && $oldCover !== (string) $newCoverName) {
                    $this->deleteCoverFile($oldCover);
                }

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
            if ($uploadedFileName !== null) {
                $this->deleteCoverFile($uploadedFileName);
            }

            return redirect()->back()->with('error', 'Thao tác không thành công: ' . $e->getMessage());
        }
    }

    // DANH SÁCH SÁCH ĐÃ THU HỒI
    private function getTrashFilterState(BookModel $model): array
    {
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

        $offset  = ($page - 1) * $limit;
        $rawList = $model->getTrashedBooks($keyword, $the_loai, $nxb, $trang_thai, $limit, $offset);
        $ds_sach = array_map(fn (array $row): array => $this->formatBookRow($row), $rawList);

        return [
            'ds_sach'      => $ds_sach,
            'keyword'      => $keyword,
            'the_loai'     => $the_loai,
            'nxb'          => $nxb,
            'trang_thai'   => $trang_thai,
            'is_filtering' => ($the_loai !== '' || $nxb !== '' || $trang_thai !== ''),
            'limit'        => $limit,
            'total_rows'   => $total_rows,
            'total_page'   => $total_page,
            'page'         => $page,
        ];
    }

    // DANH SÁCH SÁCH ĐÃ THU HỒI
    public function trash()
    {
        $model = new BookModel();
        $state = $this->getTrashFilterState($model);

        return view('Books/trash', array_merge($state, [
            'title'       => 'Sách đã thu hồi',
            'ds_the_loai' => $model->getAllCategories(false),
            'ds_nxb'      => $model->getAllPublishers(false),
        ]));
    }

    // API nội bộ trả JSON cho Fetch API lọc sách đã thu hồi không reload trang
    public function filterTrash()
    {
        try {
            $model = new BookModel();
            $state = $this->getTrashFilterState($model);

            return $this->response->setJSON([
                'ok'         => true,
                'data'       => $state['ds_sach'],
                'pagination' => [
                    'page'       => $state['page'],
                    'limit'      => $state['limit'],
                    'total_rows' => $state['total_rows'],
                    'total_page' => $state['total_page'],
                    'showing'    => count($state['ds_sach']),
                ],
                'filters'    => [
                    'keyword'      => $state['keyword'],
                    'the_loai'     => $state['the_loai'],
                    'nxb'          => $state['nxb'],
                    'trang_thai'   => $state['trang_thai'],
                    'is_filtering' => $state['is_filtering'],
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'ok'      => false,
                'message' => 'Không thể tải danh sách sách đã thu hồi: ' . $e->getMessage(),
            ]);
        }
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
        if ($keyword !== '')    $queryParams['keyword']    = $keyword;
        if ($the_loai !== '')   $queryParams['the_loai']   = $the_loai;
        if ($nxb !== '')        $queryParams['nxb']        = $nxb;
        if ($trang_thai !== '') $queryParams['trang_thai'] = $trang_thai;
        if ($limit !== 10)      $queryParams['limit']      = $limit;
        if ($page > 1)          $queryParams['page']       = $page;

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

            // 2. XÓA HẲN (DELETE sach_the_loai, DELETE sach & xóa file ảnh bìa)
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
                $this->deleteCoverFile($existing['anh_bia'] ?? '');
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