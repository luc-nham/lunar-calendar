# lunar-calendar 4

Thư viện PHP **Âm lịch Việt Nam** (và lịch âm dương Trung Hoa), tính trực tiếp từ các thuật toán
thiên văn chuẩn: **VSOP87** cho Mặt Trời, **Meeus ch. 49** cho Trăng mới, **IAU 1980** cho chương
động, **Espenak–Meeus** cho ΔT. Không dùng bảng tra hay công thức gần đúng theo chu kỳ.

*A PHP library for the Vietnamese (and Chinese) lunisolar calendar, computed from standard
astronomical algorithms. English summary at the end.*

- PHP ≥ 8.2, không phụ thuộc thư viện ngoài.
- Năm âm lịch hỗ trợ: 1000–2999 (đã đối chiếu kỹ 1900–2050, xem [Độ chính xác](#độ-chính-xác)).
- Mọi đối tượng đều bất biến (immutable).

```bash
composer require luc-nham/lunar-calendar:^4.0
```

## Bắt đầu nhanh

```php
use LucNham\LunarCalendar\LunarDate;

$tet = LunarDate::fromGregorian('2025-01-29');
echo $tet;                          // 2025-01-01
echo $tet->format('d/m/Y');         // 01/01/2025
echo $tet->sexagenary()->year;      // Ất Tị

$d = LunarDate::of(2025, 6, 1, leap: true);   // mùng 1 tháng 6 nhuận năm 2025
echo $d->toDateTime()->format('Y-m-d');        // 2025-07-25

$trungThu = LunarDate::parse('15/08/2025');
echo $trungThu->toDateTime()->format('d/m/Y'); // 06/10/2025

LunarDate::now();                              // hôm nay, theo giờ Việt Nam
```

## Tạo ngày âm lịch

| Cách gọi | Ý nghĩa |
| --- | --- |
| `LunarDate::fromGregorian('2025-01-29 08:30')` | Từ ngày dương: chuỗi, `DateTimeInterface` hoặc Unix timestamp |
| `LunarDate::now()` | Thời điểm hiện tại |
| `LunarDate::of(2025, 6, 1, leap: true, hour: 9)` | Từ năm/tháng/ngày âm; ngày không tồn tại sẽ ném `InvalidLunarDateException` |
| `LunarDate::parse('01/06+/2025 09:00')` | Từ chuỗi âm lịch |

`parse()` nhận `Y-m-d` hoặc `d/m/Y`, có thể kèm giờ `H:i` / `H:i:s`. Tháng nhuận đánh dấu bằng `+`
sau tháng (`2025-06+-01`, `01/06+/2025`), hoặc `(+)` / `[+]` / `nhuận` / `(nhuận)` ở bất kỳ đâu
(không phân biệt hoa thường).

## Đọc thông tin

```php
$d = LunarDate::of(2025, 6, 15, leap: true, hour: 22, minute: 5);

$d->year; $d->month; $d->day; $d->isLeapMonth;  // 2025, 6, 15, true
$d->hour; $d->minute; $d->second;               // 22, 5, 0
$d->daysInMonth();                              // 29
$d->lunarYear()->leapMonth();                   // 6
$d->toDateTime();                               // DateTimeImmutable 2025-08-08 22:05 +07:00
$d->getTimestamp();
```

## Định dạng

`format()` duyệt chuỗi một lượt, `\` để giữ nguyên ký tự.

| Ký tự | Giá trị | Ví dụ |
| --- | --- | --- |
| `d` / `j` | Ngày, có / không số 0 | `01` / `1` |
| `m` / `n` | Tháng, có / không số 0 | `06` / `6` |
| `Y` / `y` | Năm, 4 / 2 chữ số | `2025` / `25` |
| `L` | `+` nếu là tháng nhuận | `+` |
| `t` | Số ngày của tháng | `29` |
| `H G h g i s A a e P O T Z U …` | Như `DateTime::format()` | `22:05` |

```php
$d->format('d/mL/Y H:i');                            // 15/06+/2025 22:05
$d->format('\N\g\à\y j \t\h\á\n\g n');               // Ngày 15 tháng 6
```

## Cộng trừ, so sánh

```php
LunarDate::of(2025, 1, 30)->addMonths(1);              // 2025-02-29 (tháng 2 thiếu, tự kẹp ngày)
LunarDate::of(2025, 6, 10)->addMonths(1);              // 2025-06+-10 (tháng nhuận được tính là 1 tháng)
LunarDate::of(2025, 6, 10, leap: true)->addYears(1);   // 2026-06-10
LunarDate::of(2025, 12, 29)->addDays(1);               // 2026-01-01
$a->diffInDays($b); $a->isBefore($b); $a->isSameDay($b);
```

## Năm và tháng âm lịch

```php
use LucNham\LunarCalendar\LunarYear;

$y = LunarYear::of(2025);
$y->leapMonth();          // 6
$y->days();               // 384
$y->newYear();            // LunarDate mùng 1 Tết
foreach ($y->months as $m) {
    echo $m->number, $m->isLeap ? '+' : '', ' ', $m->firstGregorianDate(), ' ', $m->days, PHP_EOL;
}
```

## Can chi

```php
$s = LunarDate::fromGregorian('2025-01-29 08:30')->sexagenary();
echo $s->year;                 // Ất Tị
echo $s->month->label();       // Mậu Dần
echo $s->day->stem->label();   // Mậu
echo $s->describe();           // Giờ Bính Thìn, ngày Mậu Tuất, tháng Mậu Dần, năm Ất Tị
echo $s->describe('en');       // Hour Bing Chen, day Wu Xu, month Wu Yin, year Yi Si
$s->hour->branch === \LucNham\LunarCalendar\Enums\Branch::Thin;  // enum
```

Quy ước: năm đổi lúc Tết, tháng đổi ở đầu tháng âm, ngày đổi lúc 0 giờ. Giờ Tý kéo dài 23:00–00:59,
và từ 23:00 can giờ đã tính theo ngày hôm sau (giữ ngày/tháng/năm đổi đúng 0 giờ theo lịch vạn niên,
đồng thời mạch 60 can chi của giờ vẫn liền lạc qua nửa đêm).

## Tiết khí

```php
use LucNham\LunarCalendar\Enums\SolarTerm;

SolarTerm::LapXuan->in(2026)->format('d/m/Y H:i');   // 04/02/2026 03:01 (giờ Việt Nam)

$now = SolarTerm::at('2025-11-07 12:00');            // tiết đang diễn ra
$now->term->label();                                 // Lập đông
$now->start; $now->end(); $now->next(); $now->previous();

foreach (SolarTerm::forYear(2026) as $t) {           // 24 tiết trong năm, theo thứ tự thời gian
    echo $t->term->label(), ' ', $t->start->format('d/m H:i'), PHP_EOL;
}
```

Nhãn hỗ trợ `vi` (mặc định), `en`, `zh`: `SolarTerm::LapXuan->label('zh')` → `立春`.

## Lịch tiết khí (can chi theo tiết)

`SolarTermDate` (từ 4.1) là lịch của Tứ trụ, Lục Nhâm, Kỳ môn, tách hẳn khỏi can chi âm lịch ở trên:

- năm đổi ở **Lập xuân** (không phải Tết);
- tháng đổi ở mỗi **tiết** (Lập xuân, Kinh trập, Thanh minh, ...): tháng 1 là Dần (từ Lập xuân), ...,
  tháng 11 là Tý (từ Đại tuyết), tháng 12 là Sửu (từ Tiểu hàn). Vì vậy 1–5/1 dương lịch vẫn thuộc
  tháng Tý của năm trước;
- ngày đổi lúc 00:00 hoặc 23:00 (`DayStart`);
- tháng và năm đổi đúng giây giao tiết, hoặc từ đầu ngày giao tiết (`TermBoundary`).

```php
use LucNham\LunarCalendar\SolarTermDate;
use LucNham\LunarCalendar\Enums\{DayStart, SolarTerm, TermBoundary};

$d = SolarTermDate::fromGregorian('2026-02-04 03:30');   // Lập xuân 2026 lúc 03:01:58 +07:00
$d->year; $d->month;                                     // 2026, 1
echo $d->sexagenary()->describe();     // Giờ Bính Dần, ngày Kỷ Dậu, tháng Canh Dần, năm Bính Ngọ
$d->sectionalTerm();                   // SolarTermMoment Lập xuân (tiết của tháng, giờ giao chính xác)
$d->principalTerm();                   // SolarTermMoment Đại hàn (trung khí gần nhất đã bắt đầu)
$d->solarTerm();                       // tiết khí (1 trong 24) đang diễn ra
$d->monthStart(); $d->monthEnd();      // mốc đầu tháng này / tháng sau, theo TermBoundary
$d->dayOfMonth();                      // 1 = ngày giao tiết
$d->solarLongitude();                  // kinh độ Mặt Trời biểu kiến, độ

// Ngày bắt đầu từ 23:00, tháng/năm đổi từ đầu ngày giao tiết:
$d = SolarTermDate::fromGregorian('2026-02-03 23:30', termBoundary: TermBoundary::StartOfDay, dayStart: DayStart::Hour23);
$d->year;                              // 2026: ngày giao Lập xuân bắt đầu lúc 23:00 ngày 03/02
echo $d->sexagenary()->day;            // Kỷ Dậu (ngày 04/02)

SolarTerm::longitudeAt('2026-02-04 03:01:58');   // ≈ 315.0
```

Đầu vào giống `LunarDate::fromGregorian()`: `DateTimeInterface`, `LunarDate`, timestamp hoặc chuỗi;
chuỗi không kèm múi giờ đọc theo `$timezone` (mặc định `+07:00`). Năm và tháng (chế độ `Exact`) chỉ
phụ thuộc thời điểm tuyệt đối; ngày, giờ và "đầu ngày" đọc theo giờ địa phương của múi giờ đó.
Giờ Tý (23:00–00:59) luôn lấy can theo ngày hôm sau từ 23:00, ở cả hai chế độ `DayStart`.

## Múi giờ và hệ lịch

Một ngày âm lịch là **tên gọi của một ngày dương**: 29/01/2025 là mùng 1 Tết dù bạn đang ở đâu.
Múi giờ chỉ dùng để đọc "bây giờ", quy đổi thời điểm (khi truyền `$timezone` vào `fromGregorian()`)
và hiển thị giờ. Bản thân lịch luôn được tính theo `CalendarZone`, mặc định là Việt Nam (`+07:00` cố
định cho mọi năm), bất kể múi giờ của máy chủ.

```php
use LucNham\LunarCalendar\CalendarZone;

LunarDate::fromGregorian('2025-01-29 08:00', new DateTimeZone('America/Los_Angeles')); // vẫn 2025-01-01
LunarDate::fromGregorian('2025-01-28T20:00:00Z', new DateTimeZone('+07:00'));           // 2025-01-01 (đổi sang 29/01 03:00 +07)

LunarDate::fromGregorian('1985-01-21', zone: CalendarZone::china());  // 1984-12-01 (Tết TQ là 20/02/1985)
CalendarZone::setDefault(CalendarZone::china());                       // đổi mặc định cho cả ứng dụng
```

| Zone | Quy tắc |
| --- | --- |
| `CalendarZone::vietnam()` (mặc định) | `+07:00` cố định cho mọi năm, giống lịch Việt Nam hiện hành |
| `CalendarZone::vietnamHistorical()` | Lịch Nhà nước/miền Bắc: `+08:00` đến 31/12/1967, `+07:00` từ 01/01/1968 (ngày QĐ 121-CP, ký 08/08/1967, có hiệu lực) |
| `CalendarZone::china()` | `+08:00` cố định |
| `CalendarZone::fixed(32400)` | Một độ lệch UTC cố định bất kỳ từ `-12:00` đến `+14:00` |

## Quy tắc lịch

1. Một ngày tính từ 0 giờ đến 0 giờ theo kinh tuyến của `CalendarZone`.
2. Tháng bắt đầu vào ngày có điểm Trăng mới (sóc).
3. Tháng chứa Đông chí là tháng 11.
4. Nếu giữa hai tháng 11 liên tiếp có 13 tháng, tháng đầu tiên không chứa trung khí (kinh độ Mặt
   Trời là bội của 30°) là tháng nhuận, mang số của tháng trước nó.

## Độ chính xác

Kiểm chứng bằng lịch thiên văn JPL DE421 (qua Skyfield) cho giai đoạn 1900–2050:

| Đại lượng | Số mẫu | Sai lệch lớn nhất | RMS |
| --- | --- | --- | --- |
| Thời điểm tiết khí | 3.600 | 26 giây | 8 giây |
| Thời điểm Trăng mới | 1.856 | 26 giây | 7 giây |
| Ngày đầu tháng + số tháng, nhuận (VN và TQ) | 1.855 / zone | 1 ngày đầu tháng (sóc 07/07/1967 lúc 23:59:58–59 UTC+7) | — |

So với dữ liệu kiểm thử của v3 (bảng Hồ Ngọc Đức, 1900–2100): 201/201 ngày Tết trùng khớp; 72/73 tháng
nhuận trùng khớp. Khác biệt duy nhất là năm **1938**: Thu phân rơi vào 23:59:09 giờ UTC+7, nên theo
UTC+7 tháng nhuận là tháng 8, còn bảng cũ (Mặt Trời kém chính xác hơn) ghi tháng 7.
`vietnamHistorical()` cho ra tháng 7, đúng với lịch thực tế dùng UTC+8 khi đó.

Ngoài khoảng 1900–2150, độ chính xác chủ yếu bị giới hạn bởi ΔT (không thể biết chính xác trước), nên
những tháng có sóc hoặc trung khí rơi sát nửa đêm có thể lệch một ngày.

## Tài liệu tham khảo

- J. Meeus, *Astronomical Algorithms*, 2nd ed., Willmann-Bell, 1998. Ch. 7 (Julian Day), 22 (nutation),
  25 & 32 (Sun, VSOP87D, Appendix III), 49 (phases of the Moon).
- P. Bretagnon, G. Francou, *Planetary theories in rectangular and spherical variables: VSOP87 solutions*,
  A&A 202, 309 (1988).
- F. Espenak, J. Meeus, *Five Millennium Canon of Solar Eclipses*, NASA/TP-2006-214141 (ΔT).
- H. Aslaksen, *The Mathematics of the Chinese Calendar* (quy tắc lịch).
- Hồ Ngọc Đức, *Âm lịch Việt Nam* (quy tắc và dữ liệu đối chiếu).

## Nâng cấp từ v3

Xem [UPGRADE-4.0.md](./UPGRADE-4.0.md).

---

## English summary

```php
use LucNham\LunarCalendar\{LunarDate, LunarYear, CalendarZone, SolarTermDate};
use LucNham\LunarCalendar\Enums\SolarTerm;

$d = LunarDate::fromGregorian('2025-01-29');    // lunar 2025-01-01 (Vietnamese calendar)
$d = LunarDate::of(2025, 6, 1, leap: true);     // leap month 6
$d = LunarDate::parse('2025-06+-01 10:30');
$d->format('d/mL/Y'); $d->toDateTime(); $d->sexagenary()->describe('en');
LunarYear::of(2025)->leapMonth();               // 6
SolarTerm::forYear(2026);                       // 24 solar terms with their start instants
SolarTermDate::fromGregorian('2026-02-04 03:30')->sexagenary(); // solar-term pillars: year from
                                                // Lập xuân, month from each sectional term
LunarDate::fromGregorian('2024-02-10', zone: CalendarZone::china());
```

The calendar is always computed for its `CalendarZone` (UTC+7 for Vietnam, UTC+8 for China);
the PHP time zone only affects "now" and how times are displayed.
