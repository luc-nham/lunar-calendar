
# Change Log
All notable changes to this project will be documented in this file.

## [4.1.0] - Unreleased
### Added
- `SolarTermDate`: lịch tiết khí (can chi theo tiết) cho Tứ trụ, Lục Nhâm. Năm đổi ở Lập xuân, tháng đổi
  ở mỗi tiết (tháng 1 Dần … tháng 12 Sửu), can chi năm/tháng/ngày/giờ, tiết của tháng, trung khí gần nhất,
  tiết khí đang diễn ra, mốc đầu/cuối tháng, ngày thứ mấy trong tháng tiết.
- `Enums\DayStart` (`Midnight`, `Hour23`): ngày của lịch tiết khí đổi lúc 00:00 hoặc 23:00.
- `Enums\TermBoundary` (`Exact`, `StartOfDay`): tháng/năm đổi đúng giây giao tiết hoặc từ đầu ngày giao.
- `SolarTerm::longitudeAt()`: kinh độ Mặt Trời biểu kiến tại một thời điểm (giữ phần lẻ giây).

### Changed
- Không đổi API 4.0. `LunarDate::sexagenary()` giữ nguyên quy ước âm lịch.

## [4.0.0] - 2026-12-18
### Changed
- Viết lại toàn bộ. API mới gọn hơn: `LunarDate`, `LunarYear`, `LunarMonth`, `CalendarZone`, `Sexagenary`,
  enum `Stem`, `Branch`, `SolarTerm`. Xem [UPGRADE-4.0.md](./UPGRADE-4.0.md).
- Thiên văn: Mặt Trời theo VSOP87D (Meeus Appendix III) + chương động IAU 1980 + quang sai;
  Trăng mới theo Meeus ch. 49 đầy đủ; ΔT theo Espenak–Meeus 2006. Sai lệch so với JPL DE421 dưới 30 giây.
- Tháng nhuận xác định theo quy tắc Đông chí/trung khí thay cho chu kỳ Metonic.
- Lịch tính theo `CalendarZone` với độ lệch cố định (mặc định Việt Nam `+07:00`, hỗ trợ Trung Hoa
  `+08:00` và `vietnamHistorical()` đổi từ `+08:00` sang `+07:00` kể từ 01/01/1968), không phụ thuộc
  múi giờ máy chủ.
- Can chi giữ ngày/tháng/năm đổi lúc 00:00, từ 23:00 chỉ can giờ tính theo ngày hôm sau.
- Kết quả được cache theo năm.

### Fixed
- Timestamp lệch 1 giây; offset `+05:30` hiển thị sai; formatter thay thế chồng ký tự;
  `g` trả về 0 lúc nửa đêm; ngày âm không tồn tại không báo lỗi.

### Removed
- `Converters`, `Resolvers`, `Attributes`, `Terms`, `Contracts`, `SolarTermDuration`, các lớp `Vn*Identifier`.

## [3.2.3] - 2025-01-11
### Fixed
- Fix Lunar leap month getter logic

## [3.2.2] - 2025-01-11
### Added
- Added magic getter to support more convenient access to Lunar date time properties

## [3.2.1] - 2025-01-10
### Changed
- Update better Solar term types definition with PHP DocBlock

## [3.2.0] - 2024-12-28
### Added
- New [toString](./src//Terms/DateTimeInterval.php) method, helps easier make PHP date time string
- 
### Fixed
- Minor differential errors

## [3.1.2] - 2024-12-25
### Fixed
- Known issues [Error: calculating next Solar term #87](https://github.com/luc-nham/lunar-calendar/issues/89)
- Misspelled namespace declaration

## [3.1.1] - 2024-11-13
### Added
- Official website in README.md
### Fixed
- Known issue [Solar term duration toArray mode key #87](https://github.com/luc-nham/lunar-calendar/issues/87)

## [3.1.0] - 2024-11-11
### Added
- Calculate the duration of a Solar Term is available now
### Changed
- Apply abstraction for Solar term class handler
### Fixed
- Solar term spell mistake

## [3.0.1] - 2024-11-06
### Fixed
- [Lunar date time format 'L' incorrect](https://github.com/luc-nham/lunar-calendar/issues/82)

## [3.0.0] - 2024-10-31
### Added
- Official release of version 3.0.0