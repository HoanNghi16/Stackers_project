<?php

namespace QuanLyChiTieu;

use mysqli;
use RuntimeException;
use Throwable;

class Controller
{
    public function __construct(private mysqli $conn)
    {
    }

    /** Lấy danh sách trường và chỉ tiêu theo nhánh, trạng thái, loại trường, tên trường. */
    public function danhSach(string $nhanh, string $trangThai = 'tat-ca', string $loai = 'tat-ca', string $tuKhoa = ''): array
    {
        $makythi = 1;
        $tuKhoa = trim($tuKhoa);
        if ($nhanh === 'tuyen-sinh') {
            $sql = "SELECT t.matruong,t.tentruong,ct.chitieu,ct.daduyet
                    FROM truonghoc t
                    LEFT JOIN chitieutuyensinh ct ON ct.matruong=t.matruong AND ct.makythi=?
                    WHERE UPPER(TRIM(t.loaitruong))='THPT'";
            if ($trangThai === 'da-duyet') $sql .= ' AND ct.matruong IS NOT NULL AND ct.daduyet=1';
            elseif ($trangThai === 'chua-duyet') $sql .= ' AND ct.matruong IS NOT NULL AND ct.daduyet=0';
            elseif ($trangThai === 'chua-co') $sql .= ' AND ct.matruong IS NULL';
            if ($tuKhoa !== '') $sql .= ' AND t.tentruong LIKE ?';
            $sql .= ' ORDER BY t.tentruong';
            $stmt = $this->conn->prepare($sql);
            if ($tuKhoa !== '') { $like = '%' . $tuKhoa . '%'; $stmt->bind_param('is', $makythi, $like); }
            else $stmt->bind_param('i', $makythi);
        } else {
            $sql = "SELECT t.matruong,t.tentruong,UPPER(TRIM(t.loaitruong)) AS loaitruong,ct.machitieu,ct.soluongyeucau
                    FROM truonghoc t
                    LEFT JOIN chitieugiaovienthamgiahd ct ON ct.matruong=t.matruong AND ct.makythi=?
                    WHERE UPPER(TRIM(t.loaitruong)) IN ('THCS','THPT')";
            $coLoai = $loai === 'THCS' || $loai === 'THPT';
            if ($coLoai) $sql .= ' AND UPPER(TRIM(t.loaitruong))=?';
            if ($trangThai === 'co') $sql .= ' AND ct.machitieu IS NOT NULL';
            elseif ($trangThai === 'chua-co') $sql .= ' AND ct.machitieu IS NULL';
            if ($tuKhoa !== '') $sql .= ' AND t.tentruong LIKE ?';
            $sql .= ' ORDER BY t.loaitruong,t.tentruong,ct.machitieu';
            $stmt = $this->conn->prepare($sql);
            if ($coLoai && $tuKhoa !== '') { $like = '%' . $tuKhoa . '%'; $stmt->bind_param('iss', $makythi, $loai, $like); }
            elseif ($coLoai) $stmt->bind_param('is', $makythi, $loai);
            elseif ($tuKhoa !== '') { $like = '%' . $tuKhoa . '%'; $stmt->bind_param('is', $makythi, $like); }
            else $stmt->bind_param('i', $makythi);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** Duyệt/cập nhật đúng bản ghi chỉ tiêu tuyển sinh đã có. Không tạo bản ghi mới. */
    public function duyetChiTieuTuyenSinh(int $matruong, int $soluong): void
    {
        $makythi = 1;
        $stmt = $this->conn->prepare("UPDATE chitieutuyensinh ct
            JOIN truonghoc t ON t.matruong=ct.matruong
            SET ct.chitieu=?, ct.daduyet=1
            WHERE ct.matruong=? AND ct.makythi=? AND UPPER(TRIM(t.loaitruong))='THPT'");
        $stmt->bind_param('iii', $soluong, $matruong, $makythi);
        $stmt->execute();
        $matched = $stmt->affected_rows;
        $stmt->close();
        if ($matched < 0) throw new RuntimeException('Không thể cập nhật chỉ tiêu tuyển sinh.');
        $check = $this->conn->prepare("SELECT 1 FROM chitieutuyensinh ct JOIN truonghoc t ON t.matruong=ct.matruong
            WHERE ct.matruong=? AND ct.makythi=? AND UPPER(TRIM(t.loaitruong))='THPT' LIMIT 1");
        $check->bind_param('ii', $matruong, $makythi);
        $check->execute();
        $exists = (bool) $check->get_result()->fetch_row();
        $check->close();
        if (!$exists) throw new RuntimeException('Không tìm thấy chỉ tiêu có sẵn của trường trong kỳ thi này.');
    }

    /** Tạo chỉ tiêu giáo viên nếu chưa có; nếu đã có thì cập nhật bản ghi hiện hữu. */
    public function luuChiTieuGiaoVien(int $matruong, int $soluong): bool
    {
        $makythi = 1;
        $this->conn->begin_transaction();
        try {
            $find = $this->conn->prepare("SELECT ct.machitieu FROM chitieugiaovienthamgiahd ct
                JOIN truonghoc t ON t.matruong=ct.matruong
                WHERE ct.matruong=? AND ct.makythi=? AND UPPER(TRIM(t.loaitruong)) IN ('THCS','THPT')
                ORDER BY ct.machitieu LIMIT 1 FOR UPDATE");
            $find->bind_param('ii', $matruong, $makythi);
            $find->execute();
            $existing = $find->get_result()->fetch_assoc();
            $find->close();
            if ($existing) {
                $id = (int) $existing['machitieu'];
                $save = $this->conn->prepare('UPDATE chitieugiaovienthamgiahd SET soluongyeucau=? WHERE machitieu=?');
                $save->bind_param('ii', $soluong, $id);
            } else {
                $school = $this->conn->prepare("SELECT 1 FROM truonghoc WHERE matruong=? AND UPPER(TRIM(loaitruong)) IN ('THCS','THPT') LIMIT 1");
                $school->bind_param('i', $matruong);
                $school->execute();
                $validSchool = (bool) $school->get_result()->fetch_row();
                $school->close();
                if (!$validSchool) throw new RuntimeException('Trường không hợp lệ.');
                $save = $this->conn->prepare('INSERT INTO chitieugiaovienthamgiahd (makythi, matruong, soluongyeucau) VALUES (?, ?, ?)');
                $save->bind_param('iii', $makythi, $matruong, $soluong);
            }
            $save->execute();
            $save->close();
            $this->conn->commit();
            return (bool) $existing;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
