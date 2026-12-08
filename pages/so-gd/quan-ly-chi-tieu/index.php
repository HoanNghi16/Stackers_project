<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../../index.php';
require_once __DIR__ . '/../../../components/layout/header.php';
require_once __DIR__ . '/../../../components/layout/sidebar.php';
require_once __DIR__ . '/../../../class/quan-ly-chi-tieu/Controller.php';

use QuanLyChiTieu\Controller;

if (($_SESSION['vaitro'] ?? '') !== 'SO_GD') {
    header('Location: /stackers_project/pages/login');
    exit;
}

function qctH($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_quan_ly_chi_tieu'])) {
    $_SESSION['csrf_quan_ly_chi_tieu'] = bin2hex(random_bytes(32));
}

$makythi = 1;
$controller = new Controller($conn);
$nhanh = ($_GET['nhanh'] ?? 'tuyen-sinh') === 'giao-vien' ? 'giao-vien' : 'tuyen-sinh';
$thongBao = null;
$loi = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postBranch = ($_POST['nhanh'] ?? '') === 'giao-vien' ? 'giao-vien' : 'tuyen-sinh';
    $nhanh = $postBranch;
    $token = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['csrf_quan_ly_chi_tieu'], $token)) {
        $loi = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $matruong = filter_var($_POST['matruong'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $soluong = trim((string) ($_POST['soluong'] ?? ''));
        if (!$matruong || !preg_match('/^[1-9][0-9]{0,8}$/', $soluong)) {
            $loi = 'Vui lòng nhập số lượng là số nguyên dương hợp lệ.';
        } else {
            try {
                if ($postBranch === 'tuyen-sinh') {
                    $controller->duyetChiTieuTuyenSinh((int) $matruong, (int) $soluong);
                    $thongBao = 'Đã lưu chỉ tiêu tuyển sinh và chuyển trạng thái sang đã duyệt.';
                } else {
                    $wasExisting = $controller->luuChiTieuGiaoVien((int) $matruong, (int) $soluong);
                    $thongBao = $wasExisting ? 'Đã cập nhật số lượng giáo viên yêu cầu.' : 'Đã tạo chỉ tiêu giáo viên tham gia hội đồng.';
                }
            } catch (Throwable $e) {
                error_log('[QuanLyChiTieu] ' . $e->getMessage());
                $loi = 'Không thể lưu dữ liệu. Vui lòng kiểm tra cấu trúc bảng và thử lại.';
            }
        }
    }
}

$trangThai = (string) ($_GET['trangthai'] ?? 'tat-ca');
$loaiTruong = (string) ($_GET['loai'] ?? 'tat-ca');
$q = trim((string) ($_GET['q'] ?? ''));
$schools = [];
try {
    $schools = $controller->danhSach($nhanh, $trangThai, $loaiTruong, $q);
} catch (Throwable $e) {
    error_log('[QuanLyChiTieu] ' . $e->getMessage());
    $loi = $loi ?: 'Không thể tải danh sách chỉ tiêu. Vui lòng kiểm tra các bảng dữ liệu.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý chỉ tiêu</title><script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800">
<?php renderHeader(); renderSidebar(); ?>
<main class="pl-72 pt-20"><div class="mx-auto max-w-7xl px-6 py-8">
    <div class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="text-2xl font-bold">Quản lý chỉ tiêu</h1></div></div>
    <?php if ($thongBao): ?><div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800"><?= qctH($thongBao) ?></div><?php endif; ?>
    <?php if ($loi): ?><div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"><?= qctH($loi) ?></div><?php endif; ?>
    <div class="mt-6 flex flex-wrap gap-2">
        <a href="?nhanh=tuyen-sinh" class="rounded-xl px-4 py-2.5 text-sm font-semibold <?= $nhanh === 'tuyen-sinh' ? 'bg-blue-700 text-white' : 'border bg-white text-slate-600' ?>">Duyệt chỉ tiêu tuyển sinh</a>
        <a href="?nhanh=giao-vien" class="rounded-xl px-4 py-2.5 text-sm font-semibold <?= $nhanh === 'giao-vien' ? 'bg-blue-700 text-white' : 'border bg-white text-slate-600' ?>">Chỉ tiêu giáo viên hội đồng</a>
    </div>
    <form method="get" class="mt-5 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-4">
        <input type="hidden" name="nhanh" value="<?= qctH($nhanh) ?>">
        <?php if ($nhanh === 'tuyen-sinh'): ?>
            <label class="text-sm font-medium">Trạng thái<select name="trangthai" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 font-normal"><option value="tat-ca" <?= $trangThai==='tat-ca'?'selected':'' ?>>Tất cả</option><option value="da-duyet" <?= $trangThai==='da-duyet'?'selected':'' ?>>Đã duyệt</option><option value="chua-duyet" <?= $trangThai==='chua-duyet'?'selected':'' ?>>Chưa duyệt</option><option value="chua-co" <?= $trangThai==='chua-co'?'selected':'' ?>>Chưa có chỉ tiêu</option></select></label>
        <?php else: ?>
            <label class="text-sm font-medium">Loại trường<select name="loai" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 font-normal"><option value="tat-ca">THCS và THPT</option><option value="THCS" <?= $loaiTruong==='THCS'?'selected':'' ?>>THCS</option><option value="THPT" <?= $loaiTruong==='THPT'?'selected':'' ?>>THPT</option></select></label>
            <label class="text-sm font-medium">Chỉ tiêu<select name="trangthai" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 font-normal"><option value="tat-ca">Tất cả</option><option value="co" <?= $trangThai==='co'?'selected':'' ?>>Đã có chỉ tiêu</option><option value="chua-co" <?= $trangThai==='chua-co'?'selected':'' ?>>Chưa có chỉ tiêu</option></select></label>
        <?php endif; ?>
        <label class="text-sm font-medium">Tên trường<input name="q" value="<?= qctH($q) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 font-normal" placeholder="Nhập tên trường"></label>
        <div class="flex items-end gap-2"><button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white">Lọc</button><a href="?nhanh=<?= qctH($nhanh) ?>" class="rounded-lg border px-4 py-2 text-sm">Xóa lọc</a></div>
    </form>
    <div class="mt-5 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"><table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Trường</th><?php if ($nhanh === 'giao-vien'): ?><th class="px-5 py-3">Loại</th><?php endif; ?><th class="px-5 py-3"><?= $nhanh === 'tuyen-sinh' ? 'Chỉ tiêu tuyển sinh' : 'Số giáo viên yêu cầu' ?></th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3">Thao tác</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        <?php foreach ($schools as $school): $hasQuota = $nhanh === 'tuyen-sinh' ? $school['daduyet'] !== null : $school['machitieu'] !== null; ?>
            <tr><td class="px-5 py-4 font-medium"><?= qctH($school['tentruong']) ?></td>
                <?php if ($nhanh === 'giao-vien'): ?><td class="px-5 py-4"><?= qctH($school['loaitruong']) ?></td><?php endif; ?>
                <td class="px-5 py-4"><?php if ($hasQuota): ?><?= (int) ($nhanh === 'tuyen-sinh' ? $school['chitieu'] : $school['soluongyeucau']) ?><?php else: ?>—<?php endif; ?></td>
                <td class="px-5 py-4"><?php if (!$hasQuota): ?><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Chưa có chỉ tiêu</span><?php elseif ($nhanh === 'tuyen-sinh' && (int)$school['daduyet'] === 0): ?><span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Chưa duyệt</span><?php elseif ($nhanh === 'tuyen-sinh'): ?><span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">Đã duyệt</span><?php else: ?><span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Đã có chỉ tiêu</span><?php endif; ?></td>
                <td class="px-5 py-3"><?php if ($nhanh === 'giao-vien' || $hasQuota): ?><form method="post" class="flex items-center gap-2"><input type="hidden" name="csrf" value="<?= qctH($_SESSION['csrf_quan_ly_chi_tieu']) ?>"><input type="hidden" name="nhanh" value="<?= qctH($nhanh) ?>"><input type="hidden" name="matruong" value="<?= (int)$school['matruong'] ?>"><input required min="1" max="999999999" type="number" name="soluong" value="<?= $hasQuota ? (int)($nhanh === 'tuyen-sinh' ? $school['chitieu'] : $school['soluongyeucau']) : '' ?>" class="w-28 rounded-lg border border-slate-300 px-3 py-2" aria-label="Số lượng"><button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white hover:bg-blue-800"><?= $nhanh === 'tuyen-sinh' ? ((int)$school['daduyet'] ? 'Lưu' : 'Duyệt và lưu') : ($hasQuota ? 'Cập nhật' : 'Thêm chỉ tiêu') ?></button></form><?php else: ?><span class="text-slate-400">Chỉ xem</span><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$schools): ?><tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Không tìm thấy trường phù hợp.</td></tr><?php endif; ?>
        </tbody></table></div>
</div></main>
</body></html>
