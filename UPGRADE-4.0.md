# Nâng cấp từ 3.x lên 4.0

Phiên bản 4 viết lại toàn bộ thư viện. API công khai thay đổi hoàn toàn và không có lớp tương thích.

## Thay đổi về kết quả

- **Lịch luôn tính theo `CalendarZone` (mặc định `+07:00` cố định)**, không còn phụ thuộc múi giờ
  đầu vào hay `date_default_timezone_get()` (và cũng không bị lệch bởi lịch sử DST/LMT của tzdata
  IANA ở các năm cũ). Ở v3, nếu máy chủ chạy UTC thì ngày Tết lệch ở khoảng 58/201 năm (1900–2100).
- **Can chi lúc 23:00–23:59 (giờ Dạ Tý):** Ở v3, từ 23:00 cả can chi ngày, tháng, năm đều nhảy sang
  ngày hôm sau. Ở v4, can chi ngày/tháng/năm đổi đúng 00:00 (khớp lịch vạn niên, không nhảy năm mới
  trước Giao thừa), chỉ can giờ từ 23:00 nối theo ngày hôm sau để giữ liền mạch 60 giờ.
- **Tên tiếng Việt 24 tiết khí** viết thường chữ thứ hai theo chính tả tiếng Việt (`Lập xuân`,
  `Đông chí` thay cho `Lập Xuân`, `Đông Chí` ở v3).
- **Năm nhuận và tháng nhuận** được xác định theo Đông chí và trung khí, không còn đoán bằng
  `năm % 19`. Kết quả trùng v3 cho 1900–2100, trừ năm 1938 (v3: nhuận 7, v4: nhuận 8; dùng
  `CalendarZone::vietnamHistorical()` để có nhuận 7). Ngoài khoảng 1900–2100 (ví dụ 2147, 2148, 1718, 1719),
  v3 sai năm nhuận.
- `getTimestamp()` chính xác đến từng giây (v3 lệch 1 giây ở khoảng một nửa số thời điểm).
- Ngày âm không tồn tại (30 của tháng thiếu, tháng nhuận không có) ném `InvalidLunarDateException`;
  v3 tự tràn sang tháng sau.
- Định dạng offset `+05:30`, `-03:30`… hoạt động đúng.

## Bảng đối chiếu API

| v3 | v4 |
| --- | --- |
| `new LunarDateTime('2025-06-01 (+)')` | `LunarDate::parse('2025-06-01 (+)')` hoặc `LunarDate::of(2025, 6, 1, leap: true)` |
| `LunarDateTime::fromGregorian('2025-01-29')` | `LunarDate::fromGregorian('2025-01-29')` |
| `LunarDateTime::now()` | `LunarDate::now()` |
| `$lunar->day`, `->month`, `->year`, `->isLeapMonth` | giữ nguyên (property readonly thật, không còn `__get`) |
| `$lunar->leap` | `$lunar->lunarYear()->leapMonth()` (`null` thay cho `0`) |
| `$lunar->jdn` | `$lunar->jdn()` (Julian Day Number nguyên của ngày dân dụng) |
| `$lunar->toDateTimeString()` | `$lunar->toDateTime()` → `DateTimeImmutable` |
| `$lunar->format('L')` (tháng có dấu +) | `$lunar->format('mL')` |
| `$lunar->format('l')` (tháng không số 0, có +) | `$lunar->format('nL')` |
| `$lunar->format('c')` (ISO âm lịch) | `$lunar->format('Y-mL-d\TH:i:sP')` |
| `$lunar->format('k')` / `'K'` | `$lunar->format('L')` hoặc tự ghép chuỗi |
| `new Sexagenary($lunar)` | `$lunar->sexagenary()` |
| `$se->D`, `$se->d` (can, chi ngày) | `$s->day->stem`, `$s->day->branch` (enum `Stem`, `Branch`) |
| `$se->Y`/`y`, `M`/`m`, `H`/`h` | `$s->year`, `$s->month`, `$s->hour` (`StemBranch`) |
| `$se->format('[D+]')` | `$s->day->label()` hoặc `$s->describe()` |
| `$se->N` (can giờ Tý), `W`/`w` (tuần Giáp) | Bỏ. `N` = `Stem::at(2 * $s->day->stem->value)` |
| `VnStemIdentifier`, `VnBranchIdentifier`, `VnSolarTermIdentifier` | `->label('vi')` (mặc định); `'en'`, `'zh'` cho ngôn ngữ khác |
| `new SolarTerm()` / `SolarTerm::now()` | `SolarTerm::at()` → `SolarTermMoment` |
| `SolarTerm::fromDate($date)` | `SolarTerm::at($date)` |
| `$term->key`, `->name`, `->ls`, `->begin` | `$m->term->name`, `$m->term->label()`, `$m->term->longitude()`, `$m->start` |
| `$term->next()`, `->previous()` | giữ nguyên trên `SolarTermMoment` |
| `new SolarTermDuration($term)` | `$m->end()` và `DateTimeImmutable::diff()` |
| `Converters\*`, `Resolvers\*`, `Attributes\*`, `Terms\*`, `Contracts\*` | Bỏ. Phần tính toán nằm ở `Astronomy\*` (nội bộ, có thể dùng trực tiếp) |

## Năm hỗ trợ

`LunarYear::MIN` = 1000 đến `LunarYear::MAX` = 2999. Ngoài khoảng đó ném `OutOfRangeException`.
Mọi exception đều implement `LucNham\LunarCalendar\Exceptions\LunarCalendarException`.
