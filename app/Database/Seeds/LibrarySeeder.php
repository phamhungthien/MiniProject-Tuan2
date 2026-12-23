<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class LibrarySeeder extends Seeder
{
    public function run()
    {
        $this->db->table('users')->ignore(true)->insertBatch([
            ['id' => 1, 'ma_nv' => 'NV001', 'ho_ten' => 'Nguyễn Văn An',          'email' => 'an.nguyen@library.vn', 'so_dien_thoai' => '0901234501', 'vai_tro' => 'qtv',         'deleted_at' => 0],
            ['id' => 2, 'ma_nv' => 'NV002', 'ho_ten' => 'Trần Thị Bình',          'email' => 'binh.tran@library.vn', 'so_dien_thoai' => '0901234502', 'vai_tro' => 'qtv',         'deleted_at' => 0],
            ['id' => 3, 'ma_nv' => 'NV003', 'ho_ten' => 'Lê Hoàng Cường',         'email' => 'cuong.le@library.vn',  'so_dien_thoai' => '0901234503', 'vai_tro' => 'nv',          'deleted_at' => 0],
            ['id' => 4, 'ma_nv' => 'NV004', 'ho_ten' => 'Phạm Minh Dung',         'email' => 'dung.pham@library.vn', 'so_dien_thoai' => '0901234504', 'vai_tro' => 'nv',          'deleted_at' => 0],
            ['id' => 5, 'ma_nv' => 'NV005', 'ho_ten' => 'Vũ Thu Hà',              'email' => 'ha.vu@library.vn',     'so_dien_thoai' => '0901234505', 'vai_tro' => 'nv',          'deleted_at' => 0],
            ['id' => 6, 'ma_nv' => 'SA006', 'ho_ten' => 'Quản trị viên hệ thống', 'email' => 'superadmin@gmail.com', 'so_dien_thoai' => '0900000001', 'vai_tro' => 'super_admin', 'deleted_at' => 0],
            ['id' => 7, 'ma_nv' => 'NV007', 'ho_ten' => 'Nguyễn Bá Khánh Tùng',   'email' => 'tung3107@gmail.com',   'so_dien_thoai' => '0799488187', 'vai_tro' => 'nv',          'deleted_at' => 0],
        ]);

        $this->db->table('accounts')->ignore(true)->insertBatch([
            ['id' => 1, 'user_id' => 1, 'username' => 'admin_an',   'password' => password_hash('123456', PASSWORD_DEFAULT),     'trang_thai' => 'Hoạt động', 'deleted_at' => 0],
            ['id' => 2, 'user_id' => 2, 'username' => 'admin_binh', 'password' => password_hash('123456', PASSWORD_DEFAULT),     'trang_thai' => 'Hoạt động', 'deleted_at' => 0],
            ['id' => 3, 'user_id' => 3, 'username' => 'nv_cuong',   'password' => password_hash('123456', PASSWORD_DEFAULT),     'trang_thai' => 'Hoạt động', 'deleted_at' => 0],
            ['id' => 4, 'user_id' => 4, 'username' => 'nv_dung',    'password' => password_hash('123456', PASSWORD_DEFAULT),     'trang_thai' => 'Hoạt động', 'deleted_at' => 0],
            ['id' => 5, 'user_id' => 5, 'username' => 'nv_ha',      'password' => password_hash('123456', PASSWORD_DEFAULT),     'trang_thai' => 'Hoạt động', 'deleted_at' => 0],
            ['id' => 6, 'user_id' => 6, 'username' => 'superadmin', 'password' => password_hash('TrinhHaAn1', PASSWORD_DEFAULT), 'trang_thai' => 'Hoạt động', 'deleted_at' => 0],
            ['id' => 7, 'user_id' => 7, 'username' => 'tung',       'password' => '$2y$10$ba9YwnblKNZ5rvLJhpWZj.VDagZBX8S6I4MCgYHORsK6eo76sWy16', 'trang_thai' => 'Hoạt động', 'deleted_at' => 0],
        ]);

        $this->db->table('the_loai_sach')->ignore(true)->insertBatch([
            ['id' => 1, 'ma_tl' => 'TL001', 'ten_the_loai' => 'Công nghệ thông tin', 'deleted_at' => 0],
            ['id' => 2, 'ma_tl' => 'TL002', 'ten_the_loai' => 'Văn học',             'deleted_at' => 0],
            ['id' => 3, 'ma_tl' => 'TL003', 'ten_the_loai' => 'Kinh tế - Quản trị',  'deleted_at' => 0],
            ['id' => 4, 'ma_tl' => 'TL004', 'ten_the_loai' => 'Kỹ năng sống',        'deleted_at' => 0],
            ['id' => 5, 'ma_tl' => 'TL005', 'ten_the_loai' => 'Khoa học - Lịch sử',  'deleted_at' => 0],
        ]);

        $this->db->table('nxb')->ignore(true)->insertBatch([
            ['id' => 1, 'ma_nxb' => 'NXB001', 'ten_nxb' => 'NXB Trẻ',              'email' => 'hopthubandoc@nxbtre.com.vn', 'dia_chi' => '161B Lý Chính Thắng, Quận 3, TP.HCM',                     'so_dien_thoai' => '02839316283', 'deleted_at' => 0],
            ['id' => 2, 'ma_nxb' => 'NXB002', 'ten_nxb' => 'NXB Kim Đồng',         'email' => 'info@nxbkimdong.com.vn',     'dia_chi' => '55 Quang Trung, Hai Bà Trưng, Hà Nội',                    'so_dien_thoai' => '02439434730', 'deleted_at' => 0],
            ['id' => 3, 'ma_nxb' => 'NXB003', 'ten_nxb' => 'NXB Giáo Dục Việt Nam','email' => 'nxbgd@moet.edu.vn',          'dia_chi' => '81 Trần Hưng Đạo, Hoàn Kiếm, Hà Nội',                     'so_dien_thoai' => '02438220801', 'deleted_at' => 0],
            ['id' => 4, 'ma_nxb' => 'NXB004', 'ten_nxb' => 'NXB Lao Động',         'email' => 'nxblaodong@yahoo.com',       'dia_chi' => '175 Giảng Võ, Đống Đa, Hà Nội',                           'so_dien_thoai' => '02438515380', 'deleted_at' => 0],
            ['id' => 5, 'ma_nxb' => 'NXB005', 'ten_nxb' => 'NXB Tổng Hợp TP.HCM',  'email' => 'tonghop@nxbhcm.com.vn',      'dia_chi' => '62 Nguyễn Thị Minh Khai, Quận 1, TP.HCM',                 'so_dien_thoai' => '02838225340', 'deleted_at' => 0],
            ['id' => 6, 'ma_nxb' => 'NXB006', 'ten_nxb' => 'NXB Văn Học',          'email' => 'nxbvanhoc2305@gmail.com',    'dia_chi' => 'Số 23 Phạm Văn Đồng, Phường Bắc Từ Liêm, Thành phố Hà Nội','so_dien_thoai' => '0913456781', 'deleted_at' => 0],
        ]);

        $this->db->table('sach')->ignore(true)->insertBatch([
            ['id' => 1,  'ma_sach' => 'Sach001', 'ten_sach' => 'Clean Code - Mã Sạch Và Con Đường Trở Thành Lập Trình Viên Giỏi', 'tac_gia' => 'Robert C. Martin',   'so_luong' => 4,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 2,  'ma_sach' => 'Sach002', 'ten_sach' => 'Giải Thuật Và Lập Trình',                                        'tac_gia' => 'Lê Minh Hoàng',      'so_luong' => 15, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 3, 'deleted_at' => 0],
            ['id' => 3,  'ma_sach' => 'Sach003', 'ten_sach' => 'Cơ Sở Dữ Liệu Quan Hệ Và SQL',                                   'tac_gia' => 'Nguyễn Kim Anh',     'so_luong' => 10, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 3, 'deleted_at' => 0],
            ['id' => 4,  'ma_sach' => 'Sach004', 'ten_sach' => 'Thiết Kế Web Với HTML5, CSS3 Và PHP',                            'tac_gia' => 'Trần Văn Khoa',      'so_luong' => 8,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 5, 'deleted_at' => 0],
            ['id' => 6,  'ma_sach' => 'Sach006', 'ten_sach' => 'Mắt Biếc',                                                       'tac_gia' => 'Nguyễn Nhật Ánh',    'so_luong' => 20, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 7,  'ma_sach' => 'Sach007', 'ten_sach' => 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh',                                 'tac_gia' => 'Nguyễn Nhật Ánh',    'so_luong' => 18, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 8,  'ma_sach' => 'Sach008', 'ten_sach' => 'Dế Mèn Phiêu Lưu Ký',                                            'tac_gia' => 'Tô Hoài',            'so_luong' => 25, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 2, 'deleted_at' => 0],
            ['id' => 9,  'ma_sach' => 'Sach009', 'ten_sach' => 'Số Đỏ',                                                          'tac_gia' => 'Vũ Trọng Phụng',     'so_luong' => 7,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 4, 'deleted_at' => 0],
            ['id' => 10, 'ma_sach' => 'Sach010', 'ten_sach' => 'Nhà Giả Kim',                                                    'tac_gia' => 'Paulo Coelho',       'so_luong' => 14, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 11, 'ma_sach' => 'Sach011', 'ten_sach' => 'Cha Giàu Cha Nghèo',                                             'tac_gia' => 'Robert T. Kiyosaki', 'so_luong' => 16, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 12, 'ma_sach' => 'Sach012', 'ten_sach' => 'Khởi Nghiệp Tinh Gọn',                                           'tac_gia' => 'Eric Ries',          'so_luong' => 9,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 5, 'deleted_at' => 0],
            ['id' => 13, 'ma_sach' => 'Sach013', 'ten_sach' => 'Tư Duy Nhanh Và Chậm',                                           'tac_gia' => 'Daniel Kahneman',    'so_luong' => 11, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 4, 'deleted_at' => 0],
            ['id' => 14, 'ma_sach' => 'Sach014', 'ten_sach' => 'Từ Tốt Đến Vĩ Đại',                                              'tac_gia' => 'Jim Collins',        'so_luong' => 3,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 15, 'ma_sach' => 'Sach015', 'ten_sach' => 'Đắc Nhân Tâm',                                                   'tac_gia' => 'Dale Carnegie',      'so_luong' => 30, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 5, 'deleted_at' => 0],
            ['id' => 16, 'ma_sach' => 'Sach016', 'ten_sach' => 'Tuổi Trẻ Đáng Giá Bao Nhiêu',                                    'tac_gia' => 'Rosie Nguyễn',       'so_luong' => 15, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 17, 'ma_sach' => 'Sach017', 'ten_sach' => 'Cà Phê Cùng Tony',                                               'tac_gia' => 'Tony Buổi Sáng',     'so_luong' => 13, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 18, 'ma_sach' => 'Sach018', 'ten_sach' => 'Sapiens: Lược Sử Loài Người',                                    'tac_gia' => 'Yuval Noah Harari',  'so_luong' => 10, 'trang_thai' => 'Sẵn sàng', 'nxb_id' => 4, 'deleted_at' => 0],
            ['id' => 19, 'ma_sach' => 'Sach019', 'ten_sach' => 'Lược Sử Thời Gian',                                              'tac_gia' => 'Stephen Hawking',    'so_luong' => 6,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 1, 'deleted_at' => 0],
            ['id' => 20, 'ma_sach' => 'Sach020', 'ten_sach' => 'Việt Nam Sử Lược',                                               'tac_gia' => 'Trần Trọng Kim',     'so_luong' => 2,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 2, 'deleted_at' => 0],
            ['id' => 21, 'ma_sach' => 'Sach021', 'ten_sach' => 'Môn Trí Tuệ Nhân Tạo Nâng cao',                                  'tac_gia' => 'Stuart Russel',      'so_luong' => 0,  'trang_thai' => 'Tạm hết',  'nxb_id' => 5, 'deleted_at' => 0],
            ['id' => 23, 'ma_sach' => 'Sach023', 'ten_sach' => 'Tiệm tạp hóa Namiya',                                            'tac_gia' => 'Higashino Keigo',    'so_luong' => 1,  'trang_thai' => 'Sẵn sàng', 'nxb_id' => 6, 'deleted_at' => 0],
        ]);

        $this->db->table('sach_the_loai')->ignore(true)->insertBatch([
            ['sach_id' => 1,  'the_loai_id' => 1], ['sach_id' => 2,  'the_loai_id' => 1],
            ['sach_id' => 3,  'the_loai_id' => 1], ['sach_id' => 4,  'the_loai_id' => 1],
            ['sach_id' => 21, 'the_loai_id' => 1], ['sach_id' => 1,  'the_loai_id' => 2],
            ['sach_id' => 6,  'the_loai_id' => 2], ['sach_id' => 7,  'the_loai_id' => 2],
            ['sach_id' => 8,  'the_loai_id' => 2], ['sach_id' => 9,  'the_loai_id' => 2],
            ['sach_id' => 10, 'the_loai_id' => 2], ['sach_id' => 20, 'the_loai_id' => 2],
            ['sach_id' => 23, 'the_loai_id' => 2], ['sach_id' => 11, 'the_loai_id' => 3],
            ['sach_id' => 12, 'the_loai_id' => 3], ['sach_id' => 13, 'the_loai_id' => 3],
            ['sach_id' => 14, 'the_loai_id' => 3], ['sach_id' => 15, 'the_loai_id' => 4],
            ['sach_id' => 16, 'the_loai_id' => 4], ['sach_id' => 17, 'the_loai_id' => 4],
            ['sach_id' => 23, 'the_loai_id' => 4], ['sach_id' => 18, 'the_loai_id' => 5],
            ['sach_id' => 19, 'the_loai_id' => 5], ['sach_id' => 20, 'the_loai_id' => 5],
        ]);
    }
}