<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Family;
use App\Models\FamilyChild;
use App\Models\Member;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu minh họa cho cây gia phả (chỉ chạy ở môi trường local/testing).
 * Một dòng họ Nguyễn 7 đời; có vợ còn sống, vợ đã mất, nhiều vợ, con nuôi, người mất sớm.
 *   docker compose exec app php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoSeeder chỉ chạy ở local/testing.');

            return;
        }

        // [tên, giới, sinh, mất|null, danh hiệu|null]
        $to = $this->person('Nguyễn Văn Tổ', 'male', 1, 1860, 1930, 'Đệ nhất tiên thí tổ');
        $ca = $this->person('Trần Thị Cả', 'female', 1, 1865, 1940, null, true);
        $hai = $this->person('Lê Thị Hai', 'female', 1, 1870, 1950, null, true);
        $f1 = $this->marry($to, $ca, 1);
        $f2 = $this->marry($to, $hai, 2);

        $truong = $this->person('Nguyễn Văn Trưởng', 'male', 2, 1890, 1960, 'Viên tử');
        $ut = $this->person('Nguyễn Thị Út', 'female', 2, 1893, 1975);
        $nuoi = $this->person('Nguyễn Văn Nuôi', 'male', 2, 1897, 1970);
        $this->child($f1, $truong, 1);
        $this->child($f2, $ut, 1);
        $this->child($f2, $nuoi, 2, 'adopted');

        // Đời 3
        $lan = $this->person('Phạm Thị Lan', 'female', 2, 1894, 1980, null, true);
        $fTruong = $this->marry($truong, $lan, 1);
        $hung = $this->person('Nguyễn Văn Hùng', 'male', 3, 1918, 1990, 'Tộc trưởng');
        $hoa = $this->person('Nguyễn Thị Hoa', 'female', 3, 1921, 2002);
        $this->child($fTruong, $hung, 1);
        $this->child($fTruong, $hoa, 2);

        $mai = $this->person('Đỗ Thị Mai', 'female', 2, 1900, 1969, null, true);
        $fNuoi = $this->marry($nuoi, $mai, 1);
        $khoa = $this->person('Nguyễn Văn Khoa', 'male', 3, 1924, 1999);
        $this->child($fNuoi, $khoa, 1);

        // Đời 4
        $nga = $this->person('Vũ Thị Nga', 'female', 3, 1922, 2005, null, true);
        $fHung = $this->marry($hung, $nga, 1);
        $dung = $this->person('Nguyễn Văn Dũng', 'male', 4, 1945, 2015);
        $quang = $this->person('Nguyễn Văn Quang', 'male', 4, 1950, 2018);
        $this->child($fHung, $dung, 1);
        $this->child($fHung, $quang, 2);

        $ha = $this->person('Lương Thị Hà', 'female', 3, 1927, 2008, null, true);
        $fKhoa = $this->marry($khoa, $ha, 1);
        $bach = $this->person('Nguyễn Văn Bách', 'male', 4, 1952, null);
        $this->child($fKhoa, $bach, 1);

        // Đời 5: vợ còn sống, góa chồng
        $thu = $this->person('Bùi Thị Thu', 'female', 4, 1948, null, null, true);
        $fDung = $this->marry($dung, $thu, 1);
        $minh = $this->person('Nguyễn Văn Minh', 'male', 5, 1972, null);
        $anh = $this->person('Nguyễn Thị Anh', 'female', 5, 1975, null);
        $this->child($fDung, $minh, 1);
        $this->child($fDung, $anh, 2);

        $hanh = $this->person('Hoàng Thị Hạnh', 'female', 4, 1953, null, null, true);
        $fQuang = $this->marry($quang, $hanh, 1);
        $phuc = $this->person('Nguyễn Văn Phúc', 'male', 5, 1978, null);
        $this->child($fQuang, $phuc, 1);

        $yen = $this->person('Đinh Thị Yến', 'female', 4, 1956, null, null, true);
        $fBach = $this->marry($bach, $yen, 1);
        $son = $this->person('Nguyễn Văn Sơn', 'male', 5, 1980, null);
        $this->child($fBach, $son, 1);

        // Đời 6
        $quynh = $this->person('Ngô Thị Quỳnh', 'female', 5, 1975, null, null, true);
        $fMinh = $this->marry($minh, $quynh, 1);
        $nam = $this->person('Nguyễn Văn Nam', 'male', 6, 1998, null);
        $linh = $this->person('Nguyễn Thị Linh', 'female', 6, 2001, null);
        $this->child($fMinh, $nam, 1);
        $this->child($fMinh, $linh, 2);

        $trang = $this->person('Phan Thị Trang', 'female', 5, 1982, null, null, true);
        $fPhuc = $this->marry($phuc, $trang, 1);
        $duc = $this->person('Nguyễn Văn Đức', 'male', 6, 2005, null);
        $this->child($fPhuc, $duc, 1);

        $van = $this->person('Mai Thị Vân', 'female', 5, 1984, null, null, true);
        $fSon = $this->marry($son, $van, 1);
        $khanh = $this->person('Nguyễn Thị Khánh', 'female', 6, 2008, null);
        $this->child($fSon, $khanh, 1);

        $this->events();

        // Đời 7
        $my = $this->person('Lâm Thị Mỹ', 'female', 6, 1999, null, null, true);
        $fNam = $this->marry($nam, $my, 1);
        $an = $this->person('Nguyễn Văn An', 'male', 7, 2024, null);
        $this->child($fNam, $an, 1);
    }

    /** Sự kiện mẫu quanh ngày hiện tại, mỗi loại một vài cái để xem màu trên lịch. */
    private function events(): void
    {
        $rows = [
            ['ancestor_memorial', 'Giỗ Tổ họ Nguyễn', 4, '08:00', 'Nhà thờ họ', 'Cả họ tề tựu dâng hương, cúng tế tiên tổ. Mời con cháu về đông đủ.'],
            ['meeting', 'Họp họ cuối năm', 9, '09:00', 'Nhà thờ họ', 'Tổng kết năm, bàn việc tu sửa nhà thờ và quỹ khuyến học.'],
            ['longevity', 'Mừng thọ cụ Nguyễn Thị Út', 9, '18:00', 'Nhà ông Hùng', 'Mừng thọ 90 tuổi.'],
            ['education', 'Trao học bổng khuyến học', 14, '15:00', 'Nhà văn hóa thôn', null],
            ['community', 'Dọn dẹp, sơn lại nhà thờ', 20, '07:30', 'Nhà thờ họ', 'Mang theo dụng cụ.'],
            ['meeting', 'Họp ban liên lạc', 20, '20:00', 'Trực tuyến', null],
        ];
        foreach ($rows as [$type, $title, $offset, $time, $place, $desc]) {
            Event::firstOrCreate(['title' => $title], [
                'type' => $type, 'starts_at' => now()->startOfMonth()->addDays($offset)->format('Y-m-d').' '.$time.':00',
                'recurrence' => 'none', 'location' => $place, 'description' => $desc,
            ]);
        }
    }

    private function person(string $name, string $gender, int $gen, int $born, ?int $died, ?string $title = null, bool $inLaw = false): Member
    {
        $m = Member::firstOrNew(['full_name' => $name]);
        $m->fill([
            'gender' => $gender, 'generation' => $gen, 'title' => $title, 'is_in_law' => $inLaw,
            'birth_date' => "$born-01-01", 'birth_precision' => 'year',
            'status' => $died ? 'deceased' : 'living',
            'death_date' => $died ? "$died-01-01" : null, 'death_precision' => $died ? 'year' : 'unknown',
            'privacy_level' => 'clan',
        ])->save();

        return $m;
    }

    private function marry(Member $husband, Member $wife, int $order): Family
    {
        return Family::firstOrCreate(
            ['husband_id' => $husband->id, 'wife_id' => $wife->id],
            ['kind' => 'marriage', 'sort_order' => $order],
        );
    }

    private function child(Family $family, Member $child, int $order, string $relation = 'biological'): void
    {
        FamilyChild::firstOrCreate(
            ['family_id' => $family->id, 'child_id' => $child->id],
            ['relation' => $relation, 'birth_order' => $order],
        );
    }
}
