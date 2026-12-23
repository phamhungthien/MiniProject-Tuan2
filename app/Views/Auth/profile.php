<?php
/** @var array $account */
$form_errors = session()->getFlashdata('form_errors') ?? [];
$roleLabels  = [
    'super_admin' => ['label' => 'Super Admin',   'class' => 'bg-danger'],
    'qtv'         => ['label' => 'Quản trị viên', 'class' => 'bg-primary'],
    'nv'          => ['label' => 'Nhân viên',     'class' => 'bg-success'],
];
$roleInfo = $roleLabels[$account['vai_tro'] ?? ''] ?? ['label' => $account['vai_tro'] ?? '-', 'class' => 'bg-secondary'];
?>

<?= $this->extend('Layouts/admin') ?>

<?= $this->section('content') ?>
<div class="app-content-header">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <h3 class="mb-0">Hồ sơ cá nhân</h3>
        <a href="<?= base_url('books') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Quay lại trang sách
        </a>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-person-badge me-1"></i> Thông tin tài khoản</h5>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-5 text-muted">Mã nhân viên</dt>
                            <dd class="col-7 fw-semibold"><?= esc($account['ma_nv']) ?></dd>

                            <dt class="col-5 text-muted">Họ và tên</dt>
                            <dd class="col-7 fw-semibold"><?= esc($account['ho_ten']) ?></dd>

                            <dt class="col-5 text-muted">Tên đăng nhập</dt>
                            <dd class="col-7"><code><?= esc($account['username']) ?></code></dd>

                            <dt class="col-5 text-muted">Email</dt>
                            <dd class="col-7"><?= esc($account['email']) ?></dd>

                            <dt class="col-5 text-muted">Số điện thoại</dt>
                            <dd class="col-7"><?= esc($account['so_dien_thoai']) ?></dd>

                            <dt class="col-5 text-muted">Vai trò</dt>
                            <dd class="col-7">
                                <span class="badge <?= esc($roleInfo['class']) ?>"><?= esc($roleInfo['label']) ?></span>
                            </dd>

                            <dt class="col-5 text-muted">Trạng thái</dt>
                            <dd class="col-7">
                                <span class="badge bg-success"><?= esc($account['trang_thai']) ?></span>
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-key me-1"></i> Đổi mật khẩu</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="<?= base_url('profile/change-password') ?>" novalidate>
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="current_password">
                                    Mật khẩu hiện tại <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="current_password" name="current_password"
                                       class="form-control <?= !empty($form_errors['current_password']) ? 'is-invalid' : '' ?>"
                                       autocomplete="current-password">
                                <?php if (!empty($form_errors['current_password'])): ?>
                                    <div class="invalid-feedback"><?= esc($form_errors['current_password']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="new_password">
                                    Mật khẩu mới <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="new_password" name="new_password"
                                       class="form-control <?= !empty($form_errors['new_password']) ? 'is-invalid' : '' ?>"
                                       autocomplete="new-password"
                                       placeholder="Tối thiểu 6 ký tự">
                                <?php if (!empty($form_errors['new_password'])): ?>
                                    <div class="invalid-feedback"><?= esc($form_errors['new_password']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="confirm_password">
                                    Xác nhận mật khẩu mới <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="confirm_password" name="confirm_password"
                                       class="form-control <?= !empty($form_errors['confirm_password']) ? 'is-invalid' : '' ?>"
                                       autocomplete="new-password">
                                <?php if (!empty($form_errors['confirm_password'])): ?>
                                    <div class="invalid-feedback"><?= esc($form_errors['confirm_password']) ?></div>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Cập nhật mật khẩu
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>